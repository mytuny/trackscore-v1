<?php

namespace App\Controller;

use App\Entity\Board;
use App\Entity\Leaderboard as EntityLeaderboard;
use App\Entity\Player;
use App\Entity\Score;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/api")
 */
class ApiController extends AbstractController
{
    /**
     * Update/Add the score of a player in a leaderboard.
     *
     * @Route("/board/{adminUuid}/players/{playerId}/score", name="api_board_score_create", methods={"POST","HEAD"})
     */
    public function score(string $adminUuid, int $playerId, Request $request): JsonResponse
    {
        $operation = $request->request->get('operation');
        $value = $request->request->get('value');

        // Retrieve the board
        $repository1 = $this->getDoctrine()->getRepository(Board::class);
        $board = $repository1->findOneBy(['uuidAdmin' => $adminUuid]);
        // Retrieve the player
        $repository2 = $this->getDoctrine()->getRepository(Player::class);
        $player = $repository2->findOneBy(['id' => $playerId]);
        // Retrieve the score
        $repository3 = $this->getDoctrine()->getRepository(Score::class);
        $score = $repository3->findOneBy([
            'board' => $board->getId(),
            'player' => $player->getId(),
        ]);

        if (is_null($score)) {
            $score = new Score();
            $score->setBoard($board);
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
}
