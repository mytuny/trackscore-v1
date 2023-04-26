<?php

namespace App\Controller;

use App\Entity\Board;
use App\Entity\Live;
use App\Entity\Player;
use App\Entity\QuickQuestion;
use App\Entity\Score;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * @Route("/api")
 */
class ApiController extends AbstractController
{
    private $doctrine;

    public function __construct(ManagerRegistry $doctrine)
    {
        $this->doctrine = $doctrine;
    }

    /**
     * Update/Add the score of a player in a leaderboard.
     *
     * @Route("/board/{adminUuid}/players/{playerId}/score", name="api_board_score_create", methods={"POST","HEAD"})
     */
    public function score(string $adminUuid, int $playerId, Request $request): JsonResponse
    {
        $value = $request->request->get('value');

        // Retrieve the board
        $repository1 = $this->doctrine->getRepository(Board::class);
        $board = $repository1->findOneBy(['uuidAdmin' => $adminUuid]);
        // Retrieve the player
        $repository2 = $this->doctrine->getRepository(Player::class);
        $player = $repository2->findOneBy(['id' => $playerId]);
        // Retrieve the score
        $repository3 = $this->doctrine->getRepository(Score::class);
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
        $newScore = $value ?? $oldScore ?? 0;

        $score->setScore($newScore);

        $entityManager = $this->doctrine->getManager();
        $entityManager->persist($score);
        $entityManager->flush();

        $data = [
            'playerId' => $player->getId(),
            'score' => $score->getScore(),
        ];

        return new JsonResponse($data);
    }

    /**
     * @Route("/myboards", name="api_myboards", methods={"POST"})
     */
    public function ajaxMBoards(Request $request, Security $security): JsonResponse
    {
        $data = !empty($request->getContent()) ? json_decode($request->getContent(), true) : [];

        $mapBoardTypes = [
            Board::TYPE_LEADERBOARD => 'Leaderboard (Classic)',
            Board::TYPE_SCOREBOARD => 'Leaderboard (With Rounds)',
            'score-board' => 'Score Board (Standard)'
        ];

        $json = [];

        if (isset($data['boards']) && !($security->getUser() instanceof UserInterface)) {
            $repository = $this->doctrine->getRepository(Board::class);

            $boards = $repository->findBy(['uuidAdmin' => $data['boards']], ['createdAt' => 'DESC']);

            foreach ($boards as $board) {
                $json[] = (object) [
                    'type' => $mapBoardTypes[$board->getType()],
                    'path' => '/board/' . $board->getUuidAdmin(),
                    'uuidAdmin' => $board->getUuidAdmin(),
                    'uuidPublic' => $board->getUuidPublic(),
                    'title' => $board->getTitle(),
                    'createdAt' => $board->getCreatedAt()
                ];
            }
        }

        if (isset($data['scoreboards']) && !($security->getUser() instanceof UserInterface)) {
            $repository = $this->doctrine->getRepository(Live::class);

            $boards = $repository->findBy(['document' => $data['scoreboards']], ['created_at' => 'DESC']);

            foreach ($boards as $board) {
                $json[] = (object) [
                    'type' => $mapBoardTypes['score-board'],
                    'path' => '/score-board/' . $board->getDocument(),
                    'uuidAdmin' => $board->getDocument(),
                    'uuidPublic' => $board->getLive(),
                    'title' => 'Score Board',
                    'createdAt' => $board->getCreatedAt()
                ];
            }
        }

        return $this->json($json);
    }

    /**
     * Save Score Board
     *
     * @Route("/score-board", name="api_score-board_create", methods={"POST","HEAD"})
     */
    public function saveScoreBoard(Request $request, Security $security): JsonResponse
    {
        $documentId = $request->request->get('docId');
        $collection = 'boards';

        $liveRepo = $this->doctrine->getRepository(Live::class);
        $exists = $liveRepo->findOneBy([
            'collection' => $collection,
            'document' => $documentId
        ]);

        if (!is_null($exists)) {
            return $this->json('Board exists', 400);
        }

        $board = new Live();
        $board->setCollection($collection);
        $board->setDocument($documentId);

        if ($security->getUser() instanceof UserInterface) {
            $board->setUser($security->getUser());
        }

        try {

            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($board);
            $entityManager->flush();

            $data = [
                'id' => $board->getId(),
                'collection' => $board->getCollection(),
                'document' => $board->getDocument(),
                'createdAt' => $board->getCreatedAt()
            ];

            return $this->json($data, 201);

        } catch (\Exception $e) {
            return $this->json($e->getMessage(), 500);
        }
    }

    /**
     * Submit Quick Answer
     *
     * @Route("/quick-answer", name="api_quick_answer", methods={"POST","HEAD"})
     */
    public function submitQuickAnswer(Request $request): JsonResponse
    {
        if (!$request->isXmlHttpRequest()) {
            throw $this->createNotFoundException();
        }

        try {
            $question = $request->request->get('question');
            $answer = $request->request->get('answer');

            $quick = new QuickQuestion();
            $quick->setQuestion($question);
            $quick->setAnswer($answer);

            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($quick);
            $entityManager->flush();

            return $this->json('OK');
            
        } catch (\Exception $e) {
            return $this->json($e->getMessage(), 500);
        }
    }
}
