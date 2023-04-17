<?php

namespace App\Controller;

use App\Entity\Player;
use App\Entity\Round;
use App\Entity\Score;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

class ScoreboardController extends BoardController
{
    public const MAX_PLAYERS_LIMIT = 150;

    protected static $boardType = 'scoreboard';

    /**
     * @Route("/scoreboard/create", name="scoreboard_create")
     */
    public function create()
    {
        return $this->redirectToRoute('board_create');
    }

    /**
     * @Route("/scoreboard/{uuid}", name="scoreboard_show")
     */
    public function show(string $uuid)
    {
        return $this->redirectToRoute('board_show', ['uuid' => $uuid]);
    }

    /**
     * @Route("/scoreboard/{adminUuid}/players", name="scoreboard_edit_players")
     */
    public function players(string $adminUuid)
    {
        return $this->redirectToRoute('board_edit_players', ['adminUuid' => $adminUuid]);
    }

    /**
     * @Route("/scoreboard/{adminUuid}/players/{playerId}", name="scoreboard_edit_player")
     */
    public function player(string $adminUuid, int $playerId)
    {
        return $this->redirectToRoute('board_edit_player', ['adminUuid' => $adminUuid, 'playerId' => $playerId]);
    }

    /**
     * Delete One Player From a Leaderboard.
     *
     * @Route("/scoreboard/{adminUuid}/players/{playerId}/delete", name="scoreboard_player_delete")
     */
    public function deletePlayer(string $adminUuid, int $playerId)
    {
        return $this->redirectToRoute('board_player_delete', ['adminUuid' => $adminUuid, 'playerId' => $playerId]);
    }

    /**
     * @Route("/scoreboard/{adminUuid}/round/add", name="scoreboard_round_add")
     */
    public function addRound(string $adminUuid)
    {
        return $this->redirectToRoute('board_round_add', ['adminUuid' => $adminUuid]);
    }

    /**
     * @Route("/scoreboard/{adminUuid}/round/{roundId}", name="scoreboard_round_edit")
     */
    public function editRound(string $adminUuid, int $roundId)
    {
        return $this->redirectToRoute('board_round_edit', ['adminUuid' => $adminUuid, 'roundId' => $roundId]);
    }

    /**
     * @Route("/scoreboard/{adminUuid}/rounds", name="scoreboard_rounds")
     */
    public function editRounds(string $adminUuid)
    {
        return $this->redirectToRoute('board_rounds', ['adminUuid' => $adminUuid]);
    }

    /**
     * @Route("/scoreboard/{adminUuid}/round/{roundId}/delete", name="scoreboard_round_delete")
     */
    public function deleteRound(string $adminUuid, int $roundId)
    {
        return $this->redirectToRoute('board_round_delete', ['adminUuid' => $adminUuid, 'roundId' => $roundId]);
    }

    /**
     * @Route("/scoreboard/{adminUuid}/import", name="scoreboard_import")
     */
    public function import(string $adminUuid)
    {
        return $this->redirectToRoute('board_import', ['adminUuid' => $adminUuid]);
    }

    /**
     * @Route("/scoreboard/{adminUuid}/import/parser", name="scoreboard_import_parser", methods={"POST","HEAD"})
     */
    public function csvDataParser(string $adminUuid, Request $request)
    {
        $post = $request->request->all();
        $data = json_decode($post['csvData']);

        $board = $this->repository->findOneBy(['uuidAdmin' => $adminUuid]);
        $entityManager = $this->doctrine->getManager();

        // Players Loop
        $players = [];
        for ($i=$post['rangeRowStartPlayers']; $i<=$post['rangeRowEndPlayers']; $i++) {
            $row = $data[$i];
            $player = $row[$post['rangeColumnPlayers']];

            $playerEntity = new Player();
            $playerEntity->setFullName($player);
            // $playerEntity->addScore($scoreEntity);
            $board->addPlayers($playerEntity);

            $players[] = $playerEntity;

            $entityManager->persist($playerEntity);
        }

        // Rounds loop
        foreach ($post['rangeColumnRound'] as $key => $roundColumnIndex) {
            $roundRowStartIndex = $post['rangeRowStartRound'][$key];
            $roundRowEndIndex = $post['rangeRowEndRound'][$key];
            $subData = array_slice($data, $roundRowStartIndex, $roundRowEndIndex-$roundRowStartIndex+1);

            $roundEntity = new Round();
            $roundEntity->setName('Round #'.($key+1));
            $roundEntity->setBoard($board);
            // $roundEntity->addScore();

            $entityManager->persist($roundEntity);

            foreach ($subData as $k => $roundScoreData) {
                if (!is_numeric($roundScoreData[$roundColumnIndex])) continue;
                $scoreEntity = new Score();
                $scoreEntity->setScore($roundScoreData[$roundColumnIndex]);
                $scoreEntity->setBoard($board);
                $scoreEntity->setRound($roundEntity);
                $scoreEntity->setPlayer($players[$k]);

                $entityManager->persist($scoreEntity);
            }
        }

        $entityManager->persist($board);
        $entityManager->flush();

        $this->addFlash('success', 'Data imported successfully');
        return $this->redirectToRoute('leaderboard_show', ['uuid' => $adminUuid]);
    }

    /**
     * @Route("/scoreboard/{adminUuid}/upgrade", name="scoreboard_upgrade")
     */
    public function upgrade(string $adminUuid)
    {
        return $this->redirectToRoute('board_upgrade', ['adminUuid' => $adminUuid]);
    }
}
