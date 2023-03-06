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

/**
 * @Route("/scoreboard")
 */
class ScoreboardController extends BoardController
{
    public const MAX_PLAYERS_LIMIT = 150;

    protected static $boardType = 'scoreboard';

    /**
     * @Route("/create", name="scoreboard_create")
     */
    public function create(Request $request, Security $security)
    {
        return parent::createBoard('scoreboard', $request, $security);
    }

    /**
     * @Route("/{uuid}", name="scoreboard_show")
     */
    public function show(string $uuid, Request $request, EntityManagerInterface $em)
    {
        // Check UUID: Admin or Public ?
        $isAdmin = $this->repository->findOneBy(['uuidAdmin' => $uuid, 'type' => 'scoreboard']);
        $isPublic = $this->repository->findOneBy(['uuidPublic' => $uuid, 'type' => 'scoreboard']);

        if (is_null($isAdmin) && is_null($isPublic)) {
            throw $this->createNotFoundException('Scoreboard Not Found');
        }

        $board = $isAdmin ?? $isPublic;

        if (is_object($isAdmin)) {
            // Show Admin Board
            return $this->admin('scoreboard', $isAdmin, $request);
        }

        if (is_object($isPublic)) {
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
            return $this->render('board/scoreboard/public.html.twig', [
                'board' => $isPublic,
                'players' => $players,
                'rounds' => $sortedRounds,
            ]);
        }
    }

    /**
     * @Route("/{adminUuid}/players", name="scoreboard_edit_players")
     */
    public function editPlayers(string $adminUuid, Request $request)
    {
        // Retrieve the scoreboard
        $scoreboard = $this->repository->findOneBy(['uuidAdmin' => $adminUuid, 'type' => 'scoreboard']);

        if (is_null($scoreboard)) {
            throw $this->createNotFoundException('Scoreboard Not Found');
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
            if ( $scoreboard->getPlayers()->count() >= $this->_getMaxPlayersLimit($scoreboard) ) {
                $txt2 = $scoreboard->isPremium() ? '' : ' Upgrade your board.';
                $this->addFlash('warning', 'You have reached the maximum players limit!' . $txt2);

                return $this->redirectToRoute('scoreboard_edit_players', ['adminUuid' => $adminUuid]);
            }

            // Alright.. Add the new player!
            $player = $formAddPlayer->getData();
            $scoreboard->addPlayers($player);

            // Update leaderboard >> Save the new player
            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($player);
            $entityManager->persist($scoreboard);
            $entityManager->flush();

            $this->addFlash('success', 'Player Added!');

            return $this->redirectToRoute('scoreboard_edit_players', ['adminUuid' => $adminUuid]);
        }

        return $this->render('board/scoreboard/edit-players.html.twig', [
            'formAddPlayer' => $formAddPlayer->createView(),
            'players' => $scoreboard->getPlayers(),
            'board' => $scoreboard,
        ]);
    }

    /**
     * @Route("/{adminUuid}/players/{playerId}", name="scoreboard_edit_player")
     */
    public function editPlayer(string $adminUuid, int $playerId, Request $request, SluggerInterface $slugger)
    {
        return $this->editBoardPlayer('scoreboard', $adminUuid, $playerId, $request, $slugger);
    }

    /**
     * Delete One Player From a Leaderboard.
     *
     * @Route("/{adminUuid}/players/{playerId}/delete", name="scoreboard_player_delete")
     */
    public function deletePlayer(string $adminUuid, int $playerId)
    {
        return $this->editBoardDeletePlayer('scoreboard', $adminUuid, $playerId);
    }

    /**
     * @Route("/{adminUuid}/share", name="scoreboard_share")
     */
    public function share(string $adminUuid, Request $request)
    {
        return parent::shareBoard('scoreboard', $adminUuid, $request);
    }

    /**
     * @Route("/{adminUuid}/round/add", name="scoreboard_round_add")
     */
    public function addRound(string $adminUuid, Request $request)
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
                return $this->redirectToRoute('scoreboard_rounds', ['adminUuid' => $adminUuid]);
            }

        }

        return $this->render('board/scoreboard/round/create-edit.html.twig', [
            'board' => $scoreboard,
            'round' => $round,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/{adminUuid}/round/{roundId}", name="scoreboard_round_edit")
     */
    public function editRound(string $adminUuid, int $roundId, Request $request)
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
            return $this->redirectToRoute('scoreboard_rounds', ['adminUuid' => $adminUuid]);
        }

        return $this->render('board/scoreboard/round/create-edit.html.twig', [
            'board' => $scoreboard,
            'round' => $round,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/{adminUuid}/rounds", name="scoreboard_rounds")
     */
    public function editRounds(string $adminUuid, Request $request)
    {
        // Retrieve the scoreboard
        $scoreboard = $this->repository->findOneBy(['uuidAdmin' => $adminUuid, 'type' => 'scoreboard']);

        if (!$scoreboard) {
            throw $this->createNotFoundException('Scoreboard Not Found');
        }

        return $this->render('board/scoreboard/round/index.html.twig', [
            'board' => $scoreboard,
        ]);
    }

    /**
     * @Route("/{adminUuid}/round/{roundId}/delete", name="scoreboard_round_delete")
     */
    public function deleteRound(string $adminUuid, int $roundId, Request $request)
    {
        // Retrieve the scoreboard
        $scoreboard = $this->repository->findOneBy(['uuidAdmin' => $adminUuid, 'type' => 'scoreboard']);

        if (!$scoreboard) {
            throw $this->createNotFoundException('Scoreboard Not Found');
        }

        $round = array_values(array_filter($scoreboard->getRounds()->toArray(), function ($r) use ($roundId) {return $r->getId() == $roundId;}));
        $round = is_array($round) && !empty($round) ? $round[0] : null;

        if ( is_null($round) ) {
            $this->addFlash('danger', 'Uknown Round!');
            return $this->redirectToRoute('scoreboard_rounds', ['adminUuid' => $adminUuid]);
        }

        $entityManager = $this->doctrine->getManager();
        $entityManager->remove($round);
        $entityManager->flush();

        $this->addFlash('success', 'Round deleted successfully!');
        return $this->redirectToRoute('scoreboard_rounds', ['adminUuid' => $adminUuid]);
    }

    /**
     * @Route("/{adminUuid}/import", name="scoreboard_import")
     */
    public function import(string $adminUuid, Request $request)
    {
        return parent::import($adminUuid, $request);
    }

    /**
     * @Route("/{adminUuid}/import/parser", name="scoreboard_import_parser", methods={"POST","HEAD"})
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
        return $this->redirectToRoute('scoreboard_show', ['uuid' => $adminUuid]);
    }

    /**
     * @Route("/{adminUuid}/upgrade", name="scoreboard_upgrade")
     */
    public function upgrade(string $adminUuid, Request $request)
    {
        return parent::upgradeBoard($adminUuid, $request);
    }
}
