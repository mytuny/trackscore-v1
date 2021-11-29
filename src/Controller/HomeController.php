<?php

namespace App\Controller;

use App\Entity\Leaderboard as LeaderboardEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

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
}
