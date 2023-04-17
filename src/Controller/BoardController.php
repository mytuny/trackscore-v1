<?php

namespace App\Controller;

use App\Entity\Board;
use App\Entity\Player;
use App\Entity\Round;
use App\Entity\Score;
use App\Form\BoardType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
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
     * @Route("/board/create", name="board_create")
     */
    public function createBoard(Request $request, Security $security)
    {
        $board = new Board();

        $form = $this->createForm(BoardType::class, $board);

        $form->add('submit', SubmitType::class, ['label' => 'Next']);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $board = $form->getData();
            $board->setTheme('default');
            // Check if there is a user's session to set him as creator
            if ($security->getUser() instanceof UserInterface) {
                $board->setUser($security->getUser());
            }
            if ($board->getType() === Board::TYPE_SCOREBOARD) {
                $board->setLayout('table');
            }
            // Save the new leaderboard
            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($board);
            $entityManager->flush();

            $this->addFlash('events', $board->getType() . '_create');
            $this->addFlash('success', 'Board created successfully');

            return $this->redirectToRoute('board_edit_players', ['adminUuid' => $board->getUuidAdmin()]);
        }

        return $this->render('board/create.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/board/{uuid}", name="board_show")
     */
    public function showBoard(string $uuid, Request $request)
    {
        // Check UUID: Admin or Public ?
        $isAdmin = $this->repository->findOneBy(['uuidAdmin' => $uuid]);
        $isPublic = $this->repository->findOneBy(['uuidPublic' => $uuid]);

        if (is_null($isAdmin) && is_null($isPublic)) {
            throw $this->createNotFoundException('Board Not Found');
        }

        if (is_object($isAdmin)) {
            // Show Admin Board
            return $this->admin($isAdmin, $request);
        }

        if (is_object($isPublic)) {
            return $this->showPublic($isPublic);
        }
    }

    private function showPublic($board)
    {
        if ($board->getType() === Board::TYPE_LEADERBOARD) {
            $players = $board->getPlayers()->toArray();

            usort($players, function ($a, $b) use ($board) {
                $s1 = $a->getScore($board)->getScore();
                $s2 = $b->getScore($board)->getScore();

                if ('down' == $board->getScoreSort()) {
                    return ($s1 < $s2) ? -1 : 1;
                }

                return ($s1 > $s2) ? -1 : 1;
            });

            // Show Admin Board
            return $this->render('board/public/index.html.twig', [
                'board' => $board,
                'players' => $players,
            ]);
        }

        if ($board->getType() === Board::TYPE_SCOREBOARD) {
            $players = $board->getPlayers()->toArray();

            usort($players, function ($a, $b) use ($board) {
                $s1 = array_sum(array_map(function (Score $item) {
                    return $item->getScore();
                }, $a->getTotalScore($board)->toArray()));
                $s2 = array_sum(array_map(function (Score $item) {
                    return $item->getScore();
                }, $b->getTotalScore($board)->toArray()));

                if ('down' == $board->getScoreSort()) {
                    return ($s1 < $s2) ? -1 : 1;
                }

                return ($s1 > $s2) ? -1 : 1;
            });

            $rounds = $board->getRounds()->toArray();
            $sortedRounds = [];
            foreach ($rounds as $round) {
                $sortedPlayers = $players;
                $roundScores = $round->getScores();
                usort($sortedPlayers, function ($a, $b) use ($board, $roundScores) {
                    $s1 = $roundScores->filter(function (Score $score) use ($a) {
                        return $score->getPlayer()->getId() === $a->getId();
                    })->first();
                    $s2 = $roundScores->filter(function (Score $score) use ($b) {
                        return $score->getPlayer()->getId() === $b->getId();
                    })->first();

                    $s1 = is_object($s1) ? $s1->getScore() : 0;
                    $s2 = is_object($s2) ? $s2->getScore() : 0;

                    if ('down' == $board->getScoreSort()) {
                        return ($s1 < $s2) ? -1 : 1;
                    }

                    return ($s1 > $s2) ? -1 : 1;
                });

                $sortedRounds[$round->getId()] = $sortedPlayers;
            }
            // Show Admin Board
            return $this->render('board/public/index.html.twig', [
                'board' => $board,
                'players' => $players,
                'rounds' => $sortedRounds,
            ]);
        }
    }

    /**
     * @Route("/board/{adminUuid}/players", name="board_edit_players")
     */
    public function editPlayers(string $adminUuid, Request $request)
    {
        // Retreive the leaderoard
        $board = $this->repository->findOneBy(['uuidAdmin' => $adminUuid]);

        if (is_null($board)) {
            throw $this->createNotFoundException('Board Not Found');
        }

        $newPlayer = new Player();

        $formAddPlayer = $this->createFormBuilder($newPlayer)
            ->add('fullName', TextType::class)
            ->add('submit', SubmitType::class, ['label' => 'Add'])
            ->getForm()
        ;

        $formAddPlayer->handleRequest($request);

        if ($formAddPlayer->isSubmitted() && $formAddPlayer->isValid()) {
            // Max Players Limit Control
            if ( $board->getPlayers()->count() >= $this->_getMaxPlayersLimit($board) ) {
                $txt2 = $board->isPremium() ? '' : ' Upgrade your board.';
                $this->addFlash('warning', 'You have reached the maximum players limit!' . $txt2);

                return $this->redirectToRoute('board_edit_players', ['adminUuid' => $adminUuid]);
            }

            // Alright.. Add the new player!
            $player = $formAddPlayer->getData();
            $board->addPlayers($player);

            // Update leaderboard >> Save the new player
            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($player);
            $entityManager->persist($board);
            $entityManager->flush();

            $this->addFlash('success', 'Player Added!');

            return $this->redirectToRoute('board_edit_players', ['adminUuid' => $adminUuid]);
        }

        return $this->render('board/admin/player/index.html.twig', [
            'formAddPlayer' => $formAddPlayer->createView(),
            'players' => $board->getPlayers(),
            'board' => $board,
        ]);
    }

    /**
     * @Route("/board/{adminUuid}/players/{playerId}", name="board_edit_player")
     */
    public function editBoardPlayer(string $adminUuid, int $playerId, Request $request, SluggerInterface $slugger)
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
                        return $this->redirectToRoute('board_edit_player', ['adminUuid' => $adminUuid, 'playerId' => $playerId]);
                    }
                } else {
                    $this->addFlash('error', 'Failed to upload the file.');
                    return $this->redirectToRoute('board_edit_player', ['adminUuid' => $adminUuid, 'playerId' => $playerId]);
                }
        
                curl_close($ch);
            }

            // Update player
            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($updatedPlayer);
            $entityManager->flush();

            $this->addFlash('success', 'Player Updated!');
            return $this->redirectToRoute('board_edit_players', ['adminUuid' => $adminUuid]);
        }

        return $this->render('board/admin/player/edit.html.twig', [
            'player' => $player,
            'board' => $board,
            'formEditPlayer' => $formEditPlayer->createView(),
        ]);
    }

    /**
     * @Route("/board/{adminUuid}/players/{playerId}/delete", name="board_player_delete")
     */
    public function editBoardDeletePlayer(string $adminUuid, int $playerId)
    {
        // Retreive the board
        $board = $this->repository->findOneBy(['uuidAdmin' => $adminUuid]);
        // Retreive the player
        $playerRepository = $this->doctrine->getRepository(Player::class);
        $player = $playerRepository->findOneBy(['id' => $playerId]);

        $board->removePlayers($player);

        $entityManager = $this->doctrine->getManager();
        $entityManager->remove($player);
        $entityManager->persist($board);
        $entityManager->flush();

        $this->addFlash('success', 'Player Deleted!');

        return $this->redirectToRoute('board_edit_players', ['adminUuid' => $adminUuid]);
    }

    public function admin(Board $board, Request $request)
    {
        $form = $this->createForm(BoardType::class, $board);

        $form->add('submit', SubmitType::class, ['label' => 'Update']);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $board = $form->getData();
            // Update board
            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($board);
            $entityManager->flush();

            $this->addFlash('success', 'Board updated!');

            return $this->redirectToRoute('board_show', ['uuid' => $board->getUuidAdmin()]);
        }

        return $this->render('board/admin/index.html.twig', [
            'board' => $board,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/board/{adminUuid}/scores", name="board_scores")
     */
    public function boardScores(string $adminUuid)
    {
        $board = $this->repository->findOneBy(['uuidAdmin' => $adminUuid]);

        return $this->render('board/admin/scores.html.twig', [
            'board' => $board
        ]);
    }

    /**
     * @Route("/board/{adminUuid}/round/add", name="board_round_add")
     */
    public function boardRoundCreate(string $adminUuid, Request $request)
    {
        // Retrieve the scoreboard
        $scoreboard = $this->repository->findOneBy(['uuidAdmin' => $adminUuid, 'type' => 'scoreboard']);

        if (!$scoreboard) {
            throw $this->createNotFoundException('Scoreboard Not Found');
        }

        $round = new Round();

        $form = $this->createFormBuilder($round)
            ->add('name', TextType::class)
            ->add('submit', SubmitType::class, ['label' => 'Add Round'])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $round = $form->getData();
            $round->setBoard($scoreboard);

            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($round);
            $entityManager->flush();

            if ($round->getId()) {
                $scores = $request->request->all('player');
                foreach ($scoreboard->getPlayers() as $player) {
                    $score = new Score();
                    $score->setBoard($scoreboard);
                    $score->setPlayer($player);
                    $score->setRound($round);
                    $score->setScore($scores[$player->getId()]);

                    $entityManager->persist($score);
                }

                $entityManager->flush();

                $this->addFlash('success', 'Round Added!');
                return $this->redirectToRoute('board_rounds', ['adminUuid' => $adminUuid]);
            }

        }

        return $this->render('board/admin/round/create-edit.html.twig', [
            'board' => $scoreboard,
            'round' => $round,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/board/{adminUuid}/round/{roundId}", name="board_round_edit")
     */
    public function boardRoundEdit(string $adminUuid, int $roundId, Request $request)
    {
        // Retrieve the scoreboard
        $scoreboard = $this->repository->findOneBy(['uuidAdmin' => $adminUuid, 'type' => 'scoreboard']);

        if (!$scoreboard) {
            throw $this->createNotFoundException('Scoreboard Not Found');
        }

        $round = array_values(array_filter($scoreboard->getRounds()->toArray(), function ($r) use ($roundId) {return $r->getId() == $roundId;}));
        $round = is_array($round) && !empty($round) ? $round[0] : null;

        $form = $this->createFormBuilder($round)
            ->add('name', TextType::class)
            ->add('submit', SubmitType::class, ['label' => 'Update Round'])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $round = $form->getData();
            $round->setBoard($scoreboard);

            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($round);

            // Delete previous scores
            foreach ($round->getScores() as $sc) {
                $entityManager->remove($sc);
            }

            $scores = $request->request->all('player');
            foreach ($scoreboard->getPlayers() as $player) {
                $score = new Score();
                $score->setBoard($scoreboard);
                $score->setPlayer($player);
                $score->setRound($round);
                $score->setScore($scores[$player->getId()]);

                $entityManager->persist($score);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Round updated!');
            return $this->redirectToRoute('board_rounds', ['adminUuid' => $adminUuid]);
        }

        return $this->render('board/admin/round/create-edit.html.twig', [
            'board' => $scoreboard,
            'round' => $round,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/board/{adminUuid}/rounds", name="board_rounds")
     */
    public function boardRounds(string $adminUuid)
    {
        // Retrieve the scoreboard
        $scoreboard = $this->repository->findOneBy(['uuidAdmin' => $adminUuid, 'type' => 'scoreboard']);

        if (!$scoreboard) {
            throw $this->createNotFoundException('Board Not Found');
        }

        return $this->render('board/admin/round/index.html.twig', [
            'board' => $scoreboard,
        ]);
    }

    /**
     * @Route("/board/{adminUuid}/round/{roundId}/delete", name="board_round_delete")
     */
    public function boardRoundDelete(string $adminUuid, int $roundId)
    {
        // Retrieve the scoreboard
        $scoreboard = $this->repository->findOneBy(['uuidAdmin' => $adminUuid, 'type' => 'scoreboard']);

        if (!$scoreboard) {
            throw $this->createNotFoundException('Board Not Found');
        }

        $round = array_values(array_filter($scoreboard->getRounds()->toArray(), function ($r) use ($roundId) {return $r->getId() == $roundId;}));
        $round = is_array($round) && !empty($round) ? $round[0] : null;

        if ( is_null($round) ) {
            $this->addFlash('danger', 'Uknown Round!');
            return $this->redirectToRoute('board_rounds', ['adminUuid' => $adminUuid]);
        }

        $entityManager = $this->doctrine->getManager();
        $entityManager->remove($round);
        $entityManager->flush();

        $this->addFlash('success', 'Round deleted successfully!');
        return $this->redirectToRoute('board_rounds', ['adminUuid' => $adminUuid]);
    }

    /**
     * @Route("/board/{adminUuid}/import", name="board_import")
     */
    public function boardImport(string $adminUuid, Request $request)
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
                while(($row = fgetcsv($handle, static::MAX_PLAYERS_LIMIT_PRIMIUM, ",")) !== false) {
                    $data[] = $row;
                }
                fclose($handle);
            }
        }

        return $this->render('board/admin/import/index.html.twig', [
            'form' => $form->createView(),
            'data' => $data,
            'adminUuid' => $adminUuid,
            'board' => $board,
        ]);
    }

    /**
     * @Route("/board/{adminUuid}/upgrade", name="board_upgrade")
     */
    public function upgradeBoard(string $adminUuid, Request $request): Response
    {
        $board = $this->repository->findOneBy(['uuidAdmin' => $adminUuid]);

        if (!$board) {
            throw $this->createNotFoundException('Invalid Board');
        }

        if ($board->isPremium()) {
            $this->addFlash('error', 'Board already upgraded!');
            return $this->redirectToRoute('board_show', ['uuid' => $adminUuid]);
        }

        return $this->render('board/admin/upgrade.html.twig', [
            'board' => $board,
            'paypalClientId' => $this->getParameter('paypal_client_id'),
        ]);
    }

    /**
     * @Route("/board/redirect/{id}", name="board_redirect")
     */
    public function board(int $id): Response
    {
        $board = $this->repository->findOneBy(['id' => $id]);
        
        return $this->redirectToRoute('board_show', ['uuid' => $board->getUuidAdmin()]);
    }

    protected function _getMaxPlayersLimit(Board $board)
    {
        return $board->isPremium() ? self::MAX_PLAYERS_LIMIT_PRIMIUM : self::MAX_PLAYERS_LIMIT;
    }
}
