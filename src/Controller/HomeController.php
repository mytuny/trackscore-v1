<?php

namespace App\Controller;

use App\Entity\Feedback;
use App\Entity\Leaderboard as LeaderboardEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class HomeController extends AbstractController
{
    /**
     * @Route("/", name="home")
     */
    public function index(): Response
    {
        return $this->render('home/index.html.twig', [
            'controller_name' => 'HomeController',
        ]);
    }

    /**
     * @Route("/latest", name="latest")
     */
    public function latest(): Response
    {
        $repository = $this->getDoctrine()->getRepository(LeaderboardEntity::class);

        $latest = $repository->findBy(['public' => true], ['createdAt' => 'DESC'], 30);

        return $this->render('home/latest.html.twig', [
            'scoreboards' => $latest,
        ]);
    }

    /**
     * @Route("/privacy", name="privacy")
     */
    public function privacy(): Response
    {
        return $this->render('home/privacy.html.twig', []);
    }

    /**
     * @Route("/feedback", name="feedback", methods={"POST"})
     */
    public function feedback(Request $request, ValidatorInterface $validator): Response
    {
        $feedback = new Feedback();
        $data = json_decode($request->getContent(), true);

        $feedback->setLabels($data['labels'] ?? '');
        $feedback->setEmail($data['email'] ?? '');
        $feedback->setMessage($data['message'] ?? '');
        $feedback->setCreatedAt(new \DateTime('now'));

        $errors = $validator->validate($feedback);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $entityManager = $this->getDoctrine()->getManager();
        $entityManager->persist($feedback);
        $entityManager->flush();

        return $this->json($feedback, Response::HTTP_CREATED);
    }

    /**
     * @Route("/myboards", name="myboards")
     */
    public function myBoards(): Response
    {
        return $this->render('home/myboards.html.twig');
    }

    /**
     * @Route("/ajax/myboards", name="ajax-myboards", methods={"POST"})
     */
    public function ajaxMBoards(Request $request): Response
    {
        $data = !empty($request->getContent()) ? json_decode($request->getContent(), true) : [];

        $json = [];

        if (isset($data['boards'])) {
            $repository = $this->getDoctrine()->getRepository(LeaderboardEntity::class);

            $boards = $repository->findBy(['uuidAdmin' => $data['boards']], ['createdAt' => 'DESC']);

            foreach ($boards as $board) {
                $json[] = (object) [
                    'uuidAdmin' => $board->getUuidAdmin(),
                    'uuidPublic' => $board->getUuidPublic(),
                    'title' => $board->getTitle(),
                    'createdAt' => $board->getCreatedAt(),
                    'updatedAt' => $board->getUpdatedAt(),
                ];
            }
        }

        return $this->json($json);
    }

    /**
     * @Route("/embed/{uuid}", name="embed")
     */
    public function embed(string $uuid): Response
    {
        $repository = $this->getDoctrine()->getRepository(LeaderboardEntity::class);

        $leaderboard = $repository->findOneBy(['uuidPublic' => $uuid]);

        $players = $leaderboard->getPlayers()->toArray();

        return $this->render('home/embed.html.twig', [
            'leaderboard' => $leaderboard,
            'players' => $players,
        ]);
    }
}
