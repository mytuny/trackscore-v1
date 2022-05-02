<?php

// src/Controller/Leaderboard.php

namespace App\Controller;

use App\Entity\Leaderboard as EntityLeaderboard;
use App\Entity\Player;
use App\Entity\Score;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Uid\Uuid;

/**
 * @Route("/leaderboard")
 */
final class Leaderboard extends AbstractController
{
    public const MAX_PLAYERS_LIMIT = 150;

    /**
     * @Route("/create", name="leaderboard_create")
     */
    public function create(Request $request)
    {
        $leaderboard = new EntityLeaderboard();

        $form = $this->createFormBuilder($leaderboard)
            ->add('title', TextType::class)
            ->add('description', TextareaType::class)
            ->add('public', CheckboxType::class, ['required' => false])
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
