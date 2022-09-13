<?php

namespace App\Controller;

use App\Entity\Leaderboard as EntityLeaderboard;
use App\Entity\Player;
use App\Entity\Score;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Validator\Constraints\File;
use function foo\func;

/**
 * @Route("/leaderboard")
 */
class LeaderboardController extends AbstractController
{
    public const MAX_PLAYERS_LIMIT = 150;

    /**
     * @Route("/create", name="leaderboard_create")
     */
    public function create(Request $request, Security $security)
    {
        $leaderboard = new EntityLeaderboard();

        $form = $this->createFormBuilder($leaderboard)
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
            ->getForm()
        ;

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $leaderboard = $form->getData();
            // Check if there is a user's session to set him as creator 
            if ($security->getUser() instanceof UserInterface) {
                $leaderboard->setUser($security->getUser());
            }
            // Save the new leaderboard
            $entityManager = $this->getDoctrine()->getManager();
            $entityManager->persist($leaderboard);
            $entityManager->flush();

            return $this->redirectToRoute('leaderboard_edit_players', ['adminUuid' => $leaderboard->getUuidAdmin()]);
        }

        return $this->render('leaderboard/create.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/{uuid}", name="leaderboard_show")
     */
    public function show(string $uuid, Request $request)
    {
        $repository = $this->getDoctrine()->getRepository(EntityLeaderboard::class);

        // Check UUID: Admin or Public ?
        $isAdmin = $repository->findOneBy(['uuidAdmin' => $uuid]);
        $isPublic = $repository->findOneBy(['uuidPublic' => $uuid]);

        if (is_null($isAdmin) && is_null($isPublic)) {
            throw $this->createNotFoundException('Leaderboard Not Found');
        }

        if (is_object($isAdmin)) {
            // Show Admin Board

            $form = $this->createFormBuilder($isAdmin)
                ->add('title', TextType::class)
                ->add('description', TextareaType::class)
                ->add('scoreSort', ChoiceType::class, [
                    'choices' => [
                        'UP (The higher the score the higher the ranking)' => 'up',
                        'DOWN (The lower the score the higher the ranking)' => 'down'
                    ],
                ])
                ->add('theme', ChoiceType::class, [
                    'choices' => [
                        'Default theme' => 'default',
                        'Dark' => 'dark',
                        'Spring' => 'spring',
                        'Handwrittn' => 'handwrittn',
                    ],
                ])
                ->add('submit', SubmitType::class, ['label' => 'Update'])
                ->getForm()
            ;

            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                $leaderboard = $form->getData();
                // Update leaderboard
                $entityManager = $this->getDoctrine()->getManager();
                $entityManager->persist($leaderboard);
                $entityManager->flush();

                $this->addFlash('success', 'Leaderboard Updated!');

                return $this->redirectToRoute('leaderboard_show', ['uuid' => $leaderboard->getUuidAdmin()]);
            }

            return $this->render('leaderboard/admin.html.twig', [
                'leaderboard' => $isAdmin,
                'form' => $form->createView(),
            ]);
        }

        if (is_object($isPublic)) {
            $players = $isPublic->getPlayers()->toArray();

            usort($players, function ($a, $b) use ($isPublic) {
                $s1 = $a->getScore($isPublic)->getScore();
                $s2 = $b->getScore($isPublic)->getScore();

                if ('down' == $isPublic->getScoreSort()) {
                    return ($s1 < $s2) ? -1 : 1;
                }

                return ($s1 > $s2) ? -1 : 1;
            });

            // Show Admin Board
            return $this->render('leaderboard/public.html.twig', [
                'leaderboard' => $isPublic,
                'players' => $players,
            ]);
        }
    }

    /**
     * @Route("/{adminUuid}/players", name="leaderboard_edit_players")
     */
    public function editPlayers(string $adminUuid, Request $request)
    {
        // Retreive the leaderoard
        $repository = $this->getDoctrine()->getRepository(EntityLeaderboard::class);
        $leaderboard = $repository->findOneBy(['uuidAdmin' => $adminUuid]);

        $newPlayer = new Player();

        $formAddPlayer = $this->createFormBuilder($newPlayer)
            ->add('fullName', TextType::class)
            ->add('submit', SubmitType::class, ['label' => 'Add'])
            ->getForm()
        ;

        $formAddPlayer->handleRequest($request);

        if ($formAddPlayer->isSubmitted() && $formAddPlayer->isValid()) {
            // Max Players Limit Control
            if (count($leaderboard->getPlayers()) >= self::MAX_PLAYERS_LIMIT) {
                $this->addFlash('warning', 'You have reached the maximum players limit!');

                return $this->redirectToRoute('leaderboard_edit_players', ['adminUuid' => $adminUuid]);
            }

            // Alright.. Add the new player!
            $player = $formAddPlayer->getData();
            $leaderboard->addPlayers($player);

            // Update leaderboard >> Save the new player
            $entityManager = $this->getDoctrine()->getManager();
            $entityManager->persist($player);
            $entityManager->persist($leaderboard);
            $entityManager->flush();

            $this->addFlash('success', 'Player Added!');

            return $this->redirectToRoute('leaderboard_edit_players', ['adminUuid' => $adminUuid]);
        }

        return $this->render('leaderboard/edit-players.html.twig', [
            'formAddPlayer' => $formAddPlayer->createView(),
            'players' => $leaderboard->getPlayers(),
            'leaderboard' => $leaderboard,
        ]);
    }

    /**
     * @Route("/{adminUuid}/players/{playerId}", name="leaderboard_edit_player")
     */
    public function editPlayer(string $adminUuid, int $playerId, Request $request, SluggerInterface $slugger)
    {
        // Retreive the leaderoard
        $repository = $this->getDoctrine()->getRepository(EntityLeaderboard::class);
        $leaderboard = $repository->findOneBy(['uuidAdmin' => $adminUuid]);

        if (!$leaderboard) {
            throw $this->createNotFoundException('Invalid Board');
        }

        $players = $leaderboard->getPlayers();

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
            ->add('submit', SubmitType::class, ['label' => 'Save Changes'])
        ;

        $formEditPlayer = $builder->getForm();

        $formEditPlayer->handleRequest($request);

        if ($formEditPlayer->isSubmitted() && $formEditPlayer->isValid()) {
            $updatedPlayer = $formEditPlayer->getData();
            $image = $formEditPlayer->get('newImage')->getData();

            if ($image) {

                $filename = pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($filename);
                $uniqueFilename = $safeFilename . '-' . uniqid() . '.' . $image->guessExtension();

                $updatedPlayer->setImage($uniqueFilename);

                // Do upload..
                try {
                    $image->move(
                        $this->getParameter('uploads_dir'),
                        $uniqueFilename
                    );
                } catch (FileException $e) {
                    $this->addFlash('error', 'Upload Error: ' . $e->getMessage());
                    $this->redirectToRoute('leaderboard_edit_player', ['adminUuid' => $adminUuid, 'playerId' => $playerId]);
                }
            }

            // Update player
            $entityManager = $this->getDoctrine()->getManager();
            $entityManager->persist($updatedPlayer);
            $entityManager->flush();

            $this->addFlash('success', 'Player Updated!');
            $this->redirectToRoute('leaderboard_edit_player', ['adminUuid' => $adminUuid, 'playerId' => $playerId]);
        }

        return $this->render('leaderboard/player.html.twig', [
            'player' => $player,
            'leaderboard' => $leaderboard,
            'formEditPlayer' => $formEditPlayer->createView(),
        ]);
    }

    /**
     * Delete One Player From a Leaderboard.
     *
     * @Route("/{adminUuid}/players/{playerId}/delete", name="leaderboard_player_delete")
     */
    public function deletePlayer(string $adminUuid, int $playerId)
    {
        // Retreive the leaderoard
        $repository1 = $this->getDoctrine()->getRepository(EntityLeaderboard::class);
        $leaderboard = $repository1->findOneBy(['uuidAdmin' => $adminUuid]);
        // Retreive the player
        $repository2 = $this->getDoctrine()->getRepository(Player::class);
        $player = $repository2->findOneBy(['id' => $playerId]);

        $leaderboard->removePlayers($player);

        $entityManager = $this->getDoctrine()->getManager();
        $entityManager->remove($player);
        $entityManager->persist($leaderboard);
        $entityManager->flush();

        $this->addFlash('success', 'Player Deleted!');

        return $this->redirectToRoute('leaderboard_edit_players', ['adminUuid' => $adminUuid]);
    }

    /**
     * Update/Add the score of a player in a leaderboard.
     *
     * @Route("/{adminUuid}/players/{playerId}/score", name="leaderboard_score_post", methods={"POST","HEAD"})
     */
    public function score(string $adminUuid, int $playerId, Request $request)
    {
        $operation = $request->request->get('operation');
        $value = $request->request->get('value');

        // Retreive the leaderoard
        $repository1 = $this->getDoctrine()->getRepository(EntityLeaderboard::class);
        $leaderboard = $repository1->findOneBy(['uuidAdmin' => $adminUuid]);
        // Retreive the player
        $repository2 = $this->getDoctrine()->getRepository(Player::class);
        $player = $repository2->findOneBy(['id' => $playerId]);

        // Retreive the score
        $repository3 = $this->getDoctrine()->getRepository(Score::class);
        $score = $repository3->findOneBy([
            'leaderboard' => $leaderboard->getId(),
            'player' => $player->getId(),
        ]);

        if (is_null($score)) {
            $score = new Score();
            $score->setLeaderboard($leaderboard);
            $score->setPlayer($player);
            $score->setScore(0);
        }

        $oldScore = $score->getScore();
        $newScore = $oldScore;

        switch ($operation) {
            case 'add':
                $newScore = $oldScore + $value;

                break;

            case 'sub':
                $newScore = $oldScore - $value;

                break;

            case 'set':
                $newScore = $value;

                break;

            default:
                $newScore = $oldScore;

                break;
        }

        $score->setScore($newScore);

        $entityManager = $this->getDoctrine()->getManager();
        $entityManager->persist($score);
        $entityManager->flush();

        $data = [
            'playerId' => $player->getId(),
            'score' => $score->getScore(),
        ];

        return new JsonResponse($data);
    }

    /**
     * @Route("/{adminUuid}/share", name="leaderboard_share")
     */
    public function share(string $adminUuid, Request $request)
    {
        // Retreive the leaderoard
        $repository = $this->getDoctrine()->getRepository(EntityLeaderboard::class);
        $leaderboard = $repository->findOneBy(['uuidAdmin' => $adminUuid]);

        return $this->render('leaderboard/share.html.twig', [
            'leaderboard' => $leaderboard,
        ]);
    }
}
