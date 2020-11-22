<?php
// src/Controller/Leaderboard.php
namespace App\Controller;

use App\Entity\Leaderboard as EntityLeaderboard;
use App\Entity\Player;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Uid\Uuid;

/**
 * @Route("/leaderboard")
 */
final class Leaderboard extends AbstractController
{
    /**
     * @Route("/create", name="leaderboard_create")
     */
    public function create(Request $request)
    {
        $leaderboard = new EntityLeaderboard();

        $form = $this->createFormBuilder($leaderboard)
            ->add('title', TextType::class)
            ->add('description', TextareaType::class)
            ->add('submit', SubmitType::class, ['label' => 'Next'])
            ->getForm();

        $form->handleRequest($request);

        if( $form->isSubmitted() && $form->isValid() ) {
            $leaderboard = $form->getData();
            // Save the new leaderboard
            $entityManager = $this->getDoctrine()->getManager();
            $entityManager->persist($leaderboard);
            $entityManager->flush();

            return $this->redirectToRoute('leaderboard_edit_players', ['id' => $leaderboard->getUuidAdmin()]);
        }

        return $this->render('leaderboard/create.html.twig', [
            'form' => $form->createView()
        ]);
    }

    /**
     * @Route("/success", name="leaderboard_success")
     */
    public function success() 
    {
        $uuidAdmin = Uuid::fromString(Uuid::v4());
        return new Response($uuidAdmin->toBase58(), 200);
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
            ->add('submit', SubmitType::class, ['label' => 'Next'])
            ->getForm();

        $formAddPlayer->handleRequest($request);

        if( $formAddPlayer->isSubmitted() && $formAddPlayer->isValid() ) {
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
            'leaderboard' => $leaderboard
        ]);
    }

    /**
     * Delete One Player From a Leaderboard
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
}