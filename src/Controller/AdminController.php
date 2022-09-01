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

    /**
     * @Route("/admin/users", name="admin_users")
     */
    public function users(EntityManagerInterface $em): Response
    {
        $userRepo = $em->getRepository(User::class);
        $users = $userRepo->findAll();

        return $this->render('admin/users.html.twig', [
            'users' => $users,
        ]);
    }

    /**
     * @Route("/admin/boards", name="admin_boards")
     */
    public function boards(EntityManagerInterface $em): Response
    {
        $boardRepo = $em->getRepository(Leaderboard::class);
        $boards = $boardRepo->findAll();

        return $this->render('admin/boards.html.twig', [
            'boards' => $boards,
        ]);
    }

    /**
     * @Route("/admin/feedbacks", name="admin_feedbacks")
     */
    public function feedbacks(EntityManagerInterface $em): Response
    {
        $feedbackRepo = $em->getRepository(Feedback::class);
        $feedbacks = $feedbackRepo->findAll();

        return $this->render('admin/feedbacks.html.twig', [
            'feedbacks' => $feedbacks,
        ]);
    }
}
