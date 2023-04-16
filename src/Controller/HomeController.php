<?php

namespace App\Controller;

use App\Entity\Board;
use App\Entity\Contact;
use App\Entity\Feedback;
use App\Entity\LostBoard;
use App\Entity\Page;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class HomeController extends AbstractController
{
    private $doctrine;

    public function __construct(ManagerRegistry $doctrine) {
        $this->doctrine = $doctrine;
    }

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
        $repository = $this->doctrine->getRepository(Board::class);

        $latest = $repository->findBy(['public' => true], ['createdAt' => 'DESC'], 30);

        return $this->render('home/latest.html.twig', [
            'boards' => $latest,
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

        $feedback->setLabels($data['feedbackType'] ?? '');
        $feedback->setEmail($data['email'] ?? '');
        $feedback->setMessage($data['message'] ?? '');
        $feedback->setCreatedAt(new \DateTime('now'));

        $errors = $validator->validate($feedback);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $entityManager = $this->doctrine->getManager();
        $entityManager->persist($feedback);
        $entityManager->flush();

        return $this->json('OK', Response::HTTP_OK);
    }

    /**
     * @Route("/myboards", name="myboards")
     */
    public function myBoards(Security $security): Response
    {
        $userBoards = [];
        if ($security->getUser() instanceof UserInterface) {
            $userBoards = $security->getUser()->getBoards();
        }
        return $this->render('home/myboards.html.twig', ['boards' => $userBoards]);
    }

    /**
     * @Route("/ajax/myboards", name="ajax-myboards", methods={"POST"})
     */
    public function ajaxMBoards(Request $request, Security $security): Response
    {
        $data = !empty($request->getContent()) ? json_decode($request->getContent(), true) : [];

        $json = [];

        if (isset($data['boards']) && !($security->getUser() instanceof UserInterface)) {
            $repository = $this->doctrine->getRepository(Board::class);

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
        $repository = $this->doctrine->getRepository(Board::class);

        $board = $repository->findOneBy(['uuidPublic' => $uuid]);

        if (!$board) {
            throw $this->createNotFoundException('Board Not Found');
        }

        $players = $board->getPlayers()->toArray();

        return $this->render('home/embed.html.twig', [
            'board' => $board,
            'players' => $players,
        ]);
    }

    /**
     * @Route("/page/{permalink}", name="page")
     */
    public function page(string $permalink): Response
    {
        $repository = $this->doctrine->getRepository(Page::class);

        $page = $repository->findOneBy(['permalink' => $permalink]);

        if (is_null($page) || !$page->getPublished()) {
            throw $this->createNotFoundException();
        }

        return $this->render('home/page.html.twig', ['page' => $page]);
    }

    /**
     * @Route("/services", name="services")
     */
    public function services(): Response
    {
        return $this->render('home/services.html.twig', []);
    }

    /**
     * @Route("/lost-board", name="lost_board")
     */
    public function lostMyBoard(Request $request): Response
    {
        $lostBoardEntity = new LostBoard();

        $form = $this->createFormBuilder($lostBoardEntity)
        ->add('email', EmailType::class)
        ->add('description', TextareaType::class)
        ->add('submit', SubmitType::class, ['label' => 'Submit'])
        ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $lostBoard = $form->getData();

            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($lostBoard);
            $entityManager->flush();

            $this->addFlash('success', 'Request sent!');
            $this->redirectToRoute('lost_board', ['_locale' => '', 'm' => 'thank-you']);
        }

        return $this->render('home/lost-board.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/contact", name="contact")
     */
    public function contact(Request $request): Response
    {
        $contact = new Contact();

        $form = $this->createFormBuilder($contact)
            ->add('name', TextType::class)
            ->add('email', EmailType::class)
            ->add('subject', TextType::class)
            ->add('message', TextareaType::class)
            ->add('submit', SubmitType::class, ['label' => 'Send Message'])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $contact = $form->getData();

            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($contact);
            $entityManager->flush();

            $this->addFlash('success', 'Your message was sent, thank you!');
            return $this->redirectToRoute('contact');
        }

        return $this->render('home/contact.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/online-leaderboard-maker", name="lp1")
     */
    public function lp1(Request $request): Response
    {
        return $this->render('home/landing-pages/online-leaderboard-maker.html.twig');
    }
}
