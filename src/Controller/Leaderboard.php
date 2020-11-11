<?php
// src/Controller/Leaderboard.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/leaderboard")
 */
final class Leaderboard extends AbstractController
{
    /**
     * @Route("/create", name="leaderboard_create")
     */
    public function create()
    {
        return $this->render('leaderboard/create.html.twig');
    }
}