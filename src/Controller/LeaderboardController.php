<?php

namespace App\Controller;

use App\Entity\Player;
use App\Entity\Score;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * @Route("/leaderboard")
 */
class LeaderboardController extends BoardController
{
    protected static $boardType = 'leaderboard';

    /**
     * @Route("/create", name="leaderboard_create")
     */
    public function create()
    {
        return $this->redirectToRoute('board_create');
    }

    /**
     * @Route("/{uuid}", name="leaderboard_show")
     */
    public function show(string $uuid)
    {
        return $this->redirectToRoute('board_show', ['uuid' => $uuid]);
    }

    /**
     * @Route("/{adminUuid}/players", name="leaderboard_edit_players")
     */
    public function players(string $adminUuid)
    {
        return $this->redirectToRoute('board_edit_players', ['adminUuid' => $adminUuid]);
    }

    /**
     * @Route("/{adminUuid}/players/{playerId}", name="leaderboard_edit_player")
     */
    public function player(string $adminUuid, int $playerId)
    {
        return $this->redirectToRoute('board_edit_player', ['adminUuid' => $adminUuid, 'playerId' => $playerId]);
    }

    /**
     * Delete One Player From a Leaderboard.
     *
     * @Route("/{adminUuid}/players/{playerId}/delete", name="leaderboard_player_delete")
     */
    public function deletePlayer(string $adminUuid, int $playerId)
    {
        return $this->redirectToRoute('board_player_delete', ['adminUuid' => $adminUuid, 'playerId' => $playerId]);
    }

    /**
     * @Route("/{adminUuid}/scores", name="leaderboard_scores")
     */
    public function scores(string $adminUuid)
    {
        return $this->redirectToRoute('board_scores', ['adminUuid' => $adminUuid]);
    }

    /**
     * @Route("/{adminUuid}/import", name="leaderboard_import")
     */
    public function import(string $adminUuid)
    {
        return $this->redirectToRoute('board_import', ['adminUuid' => $adminUuid]);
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
        $this->addFlash('events', 'import_csv_step_2');
        return $this->redirectToRoute('leaderboard_show', ['uuid' => $adminUuid]);
    }

    /**
     * @Route("/{adminUuid}/upgrade", name="leaderboard_upgrade")
     */
    public function upgrade(string $adminUuid)
    {
        return $this->redirectToRoute('board_upgrade', ['adminUuid' => $adminUuid]);
    }
}
