<?php

namespace App\Controller;

use App\Entity\Board;
use App\Entity\Leaderboard as EntityLeaderboard;
use App\Entity\Player;
use App\Entity\Score;
use Doctrine\ORM\EntityManagerInterface;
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
class LeaderboardController extends BoardController
{
    public const MAX_PLAYERS_LIMIT = 150;

    public function __construct(EntityManagerInterface $em)
    {
        parent::__construct($em);
    }

    /**
     * @Route("/create", name="leaderboard_create")
     */
    public function create(Request $request, Security $security)
    {
        return parent::createBoard('leaderboard', $request, $security);
    }

    /**
     * @Route("/{uuid}", name="leaderboard_show")
     */
    public function show(string $uuid, Request $request, EntityManagerInterface $em)
    {
        // Check UUID: Admin or Public ?
        $isAdmin = $this->repository->findOneBy(['uuidAdmin' => $uuid, 'type' => 'leaderboard']);
        $isPublic = $this->repository->findOneBy(['uuidPublic' => $uuid, 'type' => 'leaderboard']);

        if (is_null($isAdmin) && is_null($isPublic)) {
            throw $this->createNotFoundException('Leaderboard Not Found');
        }

        if (is_object($isAdmin)) {
            // Show Admin Board
            return $this->admin('leaderboard', $isAdmin, $request);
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
            return $this->render('board/leaderboard/public.html.twig', [
                'board' => $isPublic,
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
        $leaderboard = $this->repository->findOneBy(['uuidAdmin' => $adminUuid, 'type' => 'leaderboard']);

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

        return $this->render('board/leaderboard/edit-players.html.twig', [
            'formAddPlayer' => $formAddPlayer->createView(),
            'players' => $leaderboard->getPlayers(),
            'board' => $leaderboard,
        ]);
    }

    /**
     * @Route("/{adminUuid}/players/{playerId}", name="leaderboard_edit_player")
     */
    public function editPlayer(string $adminUuid, int $playerId, Request $request, SluggerInterface $slugger)
    {
        return $this->editBoardPlayer('leaderboard', $adminUuid, $playerId, $request, $slugger);
    }

    /**
     * Delete One Player From a Leaderboard.
     *
     * @Route("/{adminUuid}/players/{playerId}/delete", name="leaderboard_player_delete")
     */
    public function deletePlayer(string $adminUuid, int $playerId)
    {
        return $this->editBoardDeletePlayer('leaderboard', $adminUuid, $playerId);
    }

    /**
     * @Route("/{adminUuid}/share", name="leaderboard_share")
     */
    public function share(string $adminUuid, Request $request)
    {
        return parent::shareBoard('leaderboard', $adminUuid, $request);
    }
}
