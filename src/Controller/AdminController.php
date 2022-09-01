<?php

namespace App\Controller;

use App\Entity\Feedback;
use App\Entity\Leaderboard;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AdminController extends AbstractController
{
    /**
     * @Route("/admin", name="admin")
     */
    public function index(EntityManagerInterface $em): Response
    {
        $usersRepo = $em->getRepository(User::class);
        $usersCount = $usersRepo->count([]);

        $boardsRepo = $em->getRepository(Leaderboard::class);
        $boardsCount = $boardsRepo->count([]);

        $feedbackRepo = $em->getRepository(Feedback::class);
        $feedbacksCount = $feedbackRepo->count([]);

        return $this->render('admin/index.html.twig', [
            'usersCount' => $usersCount,
            'boardsCount' => $boardsCount,
            'feedbacksCount' => $feedbacksCount,
        ]);
    }
}
