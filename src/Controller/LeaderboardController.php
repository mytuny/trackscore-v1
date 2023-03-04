<?php

namespace App\Controller;

use App\Entity\Board;
use App\Entity\Leaderboard as EntityLeaderboard;
use App\Entity\Player;
use App\Entity\Score;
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
    protected static $boardType = 'leaderboard';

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
    public function editPlayers(string $adminUuid, Request $request, ManagerRegistry $doctrine)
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
            if ( $leaderboard->getPlayers()->count() >= $this->_getMaxPlayersLimit($leaderboard) ) {
                $txt2 = $leaderboard->isPremium() ? '' : ' Upgrade your board.';
                $this->addFlash('warning', 'You have reached the maximum players limit!' . $txt2);

                return $this->redirectToRoute('leaderboard_edit_players', ['adminUuid' => $adminUuid]);
            }

            // Alright.. Add the new player!
            $player = $formAddPlayer->getData();
            $leaderboard->addPlayers($player);

            // Update leaderboard >> Save the new player
            $entityManager = $this->doctrine->getManager();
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

    /**
     * @Route("/{adminUuid}/import", name="leaderboard_import")
     */
    public function import(string $adminUuid, Request $request)
    {
        return parent::import($adminUuid, $request);
    }

    /**
     * @Route("/{adminUuid}/import/parser", name="leaderboard_import_parser", methods={"POST","HEAD"})
     */
    public function csvDataParser(string $adminUuid, Request $request)
    {
        $post = $request->request->all();
        $data = json_decode($post['csvData']);

        $board = $this->repository->findOneBy(['uuidAdmin' => $adminUuid]);
        $entityManager = $this->doctrine->getManager();

        // Players Loop
        for ($i=$post['rangeRowStartPlayers']; $i<=$post['rangeRowEndPlayers']; $i++) {
            $row = $data[$i];
            $player = $row[$post['rangeColumnPlayers']];
            $score = $row[$post['rangeColumnScores']];

            $scoreEntity = new Score();
            $scoreEntity->setScore($score);
            $scoreEntity->setBoard($board);

            $playerEntity = new Player();
            $playerEntity->setFullName($player);
            $playerEntity->addScore($scoreEntity);

            $scoreEntity->setPlayer($playerEntity);
            $board->addPlayers($playerEntity);

            $entityManager->persist($playerEntity);
            $entityManager->persist($scoreEntity);
        }

        $entityManager->persist($board);
        $entityManager->flush();

        $this->addFlash('success', 'Data imported successfully');
        return $this->redirectToRoute('leaderboard_show', ['uuid' => $adminUuid]);
    }

    /**
     * @Route("/{adminUuid}/upgrade", name="leaderboard_upgrade")
     */
    public function upgrade(string $adminUuid, Request $request)
    {
        return parent::upgradeBoard($adminUuid, $request);
    }
}
