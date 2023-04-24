<?php 

namespace App\Controller;

use App\Entity\Live;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;

class ScorecounterController extends AbstractController
{
    /**
     * @Route("/score-board", name="score-board_new")
     */
    public function index()
    {
        return $this->render('scorecounter/index.html.twig', ['isEditable' => true]);
    }

    /**
     * @Route("/score-board/{docId}", name="score-board_show")
     */
    public function show($docId, EntityManagerInterface $em)
    {
        $repo = $em->getRepository(Live::class);
        $board = $repo->findOneBy(['document' => $docId]);

        if (is_null($board)) {
            throw $this->createNotFoundException('Board Not Found');
        }

        return $this->render('scorecounter/index.html.twig', ['docId' => $docId, 'isEditable' => true, 'liveId' => $board->getLive()]);
    }

    /**
     * @Route("/live/{liveId}", name="score-board_live")
     */
    public function live($liveId, EntityManagerInterface $em)
    {
        $repo = $em->getRepository(Live::class);
        $board = $repo->findOneBy(['live' => $liveId]);

        if (is_null($board)) {
            throw $this->createNotFoundException('Board Not Found');
        }

        return $this->render('scorecounter/index.html.twig', ['docId' => $board->getDocument(), 'isEditable' => false]);
    }
}