<?php

namespace App\Controller;

use App\Entity\Board;
use App\Entity\Player;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Routing\Annotation\Route;

class BoardController extends AbstractController
{
    public const MAX_PLAYERS_LIMIT = 50;
    public const MAX_PLAYERS_LIMIT_PRIMIUM = 500;

    protected $repository;
    protected $doctrine;

    public function __construct(EntityManagerInterface $em, ManagerRegistry $doctrine)
    {
        $this->repository = $em->getRepository(Board::class);
        $this->doctrine = $doctrine;
    }

    /**
     * @Route("/board/{id}", name="board_redirect")
     */
    public function board(int $id, EntityManagerInterface $em): Response
    {
        $boardRepo = $em->getRepository(Board::class);
        $board = $boardRepo->findOneBy(['id' => $id]);
        
        return $this->redirectToRoute($board->getType() . '_show', ['uuid' => $board->getUuidAdmin()]);
    }

    public function createBoard(string $type, Request $request, Security $security)
    {
        $board = new Board($type);

        $formBuilder = $this->createFormBuilder($board)
            ->add('title', TextType::class)
            ->add('description', TextareaType::class)
            ->add('public', CheckboxType::class, ['required' => false])
            ->add('commentable', CheckboxType::class, ['required' => false])
            ->add('score_format', ChoiceType::class, [
                'choices' => [
                    'No decimal places' => '0',
                    '1 decimal place (ex: 15.3)' => '1',
                    '2 decimal places (ex: 15.33)' => '2',
                ],
            ])
            ->add('score_unit', TextType::class, ['required' => false])
            ->add('submit', SubmitType::class, ['label' => 'Next'])
        ;

        if ($board->getType() == 'scoreboard') {
            $formBuilder->add('layout', ChoiceType::class, [
                'choices' => [
                    'Table layout' => 'table',
                    'Compact layout' => 'compact',
                ]
            ]);
        }

        $form = $formBuilder->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $board = $form->getData();
            // Check if there is a user's session to set him as creator
            if ($security->getUser() instanceof UserInterface) {
                $board->setUser($security->getUser());
            }
            // Save the new leaderboard
            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($board);
            $entityManager->flush();

            $this->addFlash('event', $type);

            return $this->redirectToRoute($type . '_edit_players', ['adminUuid' => $board->getUuidAdmin()]);
        }

        return $this->render('board/'. $type .'/create.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    public function shareBoard(string $type, string $adminUuid, Request $request)
    {
        $leaderboard = $this->repository->findOneBy(['uuidAdmin' => $adminUuid]);

        return $this->render('board/'. $type .'/share.html.twig', [
            'board' => $leaderboard,
        ]);
    }

    public function editBoardPlayer(string $type, string $adminUuid, int $playerId, Request $request, SluggerInterface $slugger)
    {
        // Retrieve the board
        $board = $this->repository->findOneBy(['uuidAdmin' => $adminUuid]);

        if (!$board) {
            throw $this->createNotFoundException('Invalid Board');
        }

        $players = $board->getPlayers();

        $player = null;
        foreach ($players as $p) {
            if ($p->getId() == $playerId) {
                $player = $p;
                break;
            }
        }

        if (!$player) {
            throw $this->createNotFoundException('Unknown player!');
        }

        $builder = $this->createFormBuilder($player)
            ->add('fullName', TextType::class)
            ->add('newImage', FileType::class, [
                'label' => 'Player image',
                'required' => false,
                'data_class' => null,
                'mapped' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '5120k',
                        'mimeTypes' => [
                            'image/png',
                            'image/jpeg',
                            'image/svg+xml',
                            'image/bmp',
                        ],
                        'mimeTypesMessage' => 'Please upload a valid image (png, jpg, jpeg, bmp, svg)'
                    ])
                ]
            ])
            ->add('image', HiddenType::class)
            ->add('eliminated', CheckboxType::class, ['required' => false])
            ->add('submit', SubmitType::class, ['label' => 'Save Changes'])
        ;

        $formEditPlayer = $builder->getForm();

        $formEditPlayer->handleRequest($request);

        if ($formEditPlayer->isSubmitted() && $formEditPlayer->isValid()) {
            $updatedPlayer = $formEditPlayer->getData();
            $image = $formEditPlayer->get('newImage')->getData();

            if ( !empty($image) ) {
                $url = 'https://upload.imagekit.io/api/v1/files/upload';
                $publicKey = 'public_s528OgZKkeuOsZUxSHkPI2YBJDw=';
                $privateKey = 'private_nNhu8MnKgXV86pJkDzS2JoH15uk=';

                $filename = pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($filename);
                $uniqueFilename = $safeFilename . '-' . uniqid() . '.' . $image->guessExtension();

                $env = $this->getParameter('kernel.environment');

                $formData = [
                    'file' => curl_file_create($image->getRealPath()),
                    'fileName' => $uniqueFilename,
                    'folder' => $env . '/player'
                ];
                
                $headers = array(
                    "Content-Type: multipart/form-data",
                    "Authorization: Basic " . base64_encode($privateKey.':'.$publicKey)
                );
        
                $ch = curl_init();
                $options = array(
                    CURLOPT_URL => $url,
                    CURLOPT_HEADER => true,
                    CURLOPT_POST => true,
                    CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_POSTFIELDS => $formData,
                    CURLOPT_INFILESIZE => $image->getSize(),
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_SSL_VERIFYPEER => false
                );
        
                curl_setopt_array($ch, $options);
                $response = curl_exec($ch);
        
                if (!curl_error($ch)) {
                    $info = curl_getinfo($ch);
                    if ($info['http_code'] == 200) {
                        list($header, $body) = explode("\r\n\r\n", $response, 2);
                        $data = json_decode($body, true);
                        $updatedPlayer->setImage($data['url']);
                    } else {
                        $this->addFlash('error', 'Upload Error: ' . $info['http_code']);
                        return $this->redirectToRoute($type . '_edit_player', ['adminUuid' => $adminUuid, 'playerId' => $playerId]);
                    }
                } else {
                    $this->addFlash('error', 'Failed to upload the file.');
                    return $this->redirectToRoute($type . '_edit_player', ['adminUuid' => $adminUuid, 'playerId' => $playerId]);
                }
        
                curl_close($ch);
            }

            // Update player
            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($updatedPlayer);
            $entityManager->flush();

            $this->addFlash('success', 'Player Updated!');
            return $this->redirectToRoute($type . '_edit_players', ['adminUuid' => $adminUuid]);
        }

        return $this->render('board/'. $type .'/player.html.twig', [
            'player' => $player,
            'board' => $board,
            'formEditPlayer' => $formEditPlayer->createView(),
        ]);
    }

    public function editBoardDeletePlayer(string $type, string $adminUuid, int $playerId)
    {
        // Retreive the board
        $board = $this->repository->findOneBy(['uuidAdmin' => $adminUuid, 'type' => $type]);
        // Retreive the player
        $playerRepository = $this->doctrine->getRepository(Player::class);
        $player = $playerRepository->findOneBy(['id' => $playerId]);

        $board->removePlayers($player);

        $entityManager = $this->doctrine->getManager();
        $entityManager->remove($player);
        $entityManager->persist($board);
        $entityManager->flush();

        $this->addFlash('success', 'Player Deleted!');

        return $this->redirectToRoute($type . '_edit_players', ['adminUuid' => $adminUuid]);
    }

    public function admin(string $type, Board $board, Request $request)
    {
        $regular = [
            'Default theme' => 'default',
            'Dark' => 'dark',
            'Spring' => 'spring',
            'Handwrittn' => 'handwrittn',
        ];

        $premium = [
            'Dots Circle' => 'dots-circle',
            'Blue Cat' => 'blue-cat',
        ];

        $themes = $board->isPremium() ? array_merge($regular, $premium) : $regular;

        $form = $this->createFormBuilder($board)
            ->add('title', TextType::class)
            ->add('description', TextareaType::class)
            ->add('scoreSort', ChoiceType::class, [
                'choices' => [
                    'UP (The higher the score the higher the ranking)' => 'up',
                    'DOWN (The lower the score the higher the ranking)' => 'down'
                ],
            ])
            ->add('theme', ChoiceType::class, [
                'choices' => $themes,
            ])
            ->add('submit', SubmitType::class, ['label' => 'Update'])
        ;

        if ($board->getType() == 'scoreboard') {
            $form->add('layout', ChoiceType::class, [
                'choices' => [
                    'Table layout' => 'table',
                    'Compact layout' => 'compact',
                ]
            ]);
        }

        $form = $form->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $board = $form->getData();
            // Update board
            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($board);
            $entityManager->flush();

            $this->addFlash('success', 'Board updated!');

            return $this->redirectToRoute($type . '_show', ['uuid' => $board->getUuidAdmin()]);
        }

        return $this->render('board/admin.html.twig', [
            'type' => $type,
            'board' => $board,
            'form' => $form->createView(),
        ]);
    }

    public function import(string $adminUuid, Request $request)
    {
        // Retreive the board
        $board = $this->repository->findOneBy(['uuidAdmin' => $adminUuid]);

        if ( !$board->isPremium() ) {
            throw $this->createAccessDeniedException('You discovred a premium feature! Upgrade your board to be able to upload from a CSV file.');
        }

        $form = $this->createFormBuilder()
            ->add('file', FileType::class)
            ->add('submit', SubmitType::class, ['label' => 'Import'])
            ->getForm();

        $form->handleRequest($request);

        $data = array();
        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('file')->getData();

            if (($handle = fopen($file->getPathName(), "r")) !== false) {
                while(($row = fgetcsv($handle)) !== false) {
                    $data[] = explode(';', $row[0]);
                }
                fclose($handle);
            }
        }

        return $this->render('board/'. static::$boardType .'/import.html.twig', [
            'form' => $form->createView(),
            'data' => $data,
            'adminUuid' => $adminUuid,
            'boardType' => static::$boardType,
        ]);
    }

    public function upgradeBoard(string $adminUuid, Request $request): Response
    {
        $board = $this->repository->findOneBy(['uuidAdmin' => $adminUuid]);

        if (!$board) {
            throw $this->createNotFoundException('Invalid Board');
        }

        if ($board->isPremium()) {
            $this->addFlash('error', 'Board already upgraded!');
            return $this->redirectToRoute(static::$boardType . '_show', ['uuid' => $adminUuid]);
        }

        return $this->render('board/upgrade.html.twig', [
            'board' => $board,
            'paypalClientId' => $this->getParameter('paypal_client_id'),
        ]);
    }

    protected function _getMaxPlayersLimit(Board $board)
    {
        return $board->isPremium() ? self::MAX_PLAYERS_LIMIT_PRIMIUM : self::MAX_PLAYERS_LIMIT;
    }
}
