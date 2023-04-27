<?php

namespace App\Controller;

use App\Entity\AdminSettings;
use App\Entity\Board;
use App\Entity\Contact;
use App\Entity\Feedback;
use App\Entity\Live;
use App\Entity\LostBoard;
use App\Entity\Order;
use App\Entity\Page;
use App\Entity\QuickQuestion;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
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

        $boardsRepo = $em->getRepository(Board::class);
        $boardsCount = $boardsRepo->count([]);

        $feedbackRepo = $em->getRepository(Feedback::class);
        $feedbacksCount = $feedbackRepo->count([]);

        $lostBoardsRepo = $em->getRepository(LostBoard::class);
        $lostBoardsCount = $lostBoardsRepo->count([]);

        $ordersRepo = $em->getRepository(Order::class);
        $ordersCount = $ordersRepo->count([]);

        $contactRepo = $em->getRepository(Contact::class);
        $contactCount = $contactRepo->count([]);

        $liveRepo = $em->getRepository(Live::class);
        $liveCount = $liveRepo->count([]);

        $pollsRepo = $em->getRepository(QuickQuestion::class);
        $pollsCount = $pollsRepo->count([]);

        return $this->render('admin/index.html.twig', [
            'usersCount' => $usersCount,
            'boardsCount' => $boardsCount,
            'feedbacksCount' => $feedbacksCount,
            'lostBoardsCount' => $lostBoardsCount,
            'ordersCount' => $ordersCount,
            'contactCount' => $contactCount,
            'liveCount' => $liveCount,
            'pollsCount' => $pollsCount,
        ]);
    }

    /**
     * @Route("/admin/users", name="admin_users")
     */
    public function users(EntityManagerInterface $em): Response
    {
        $userRepo = $em->getRepository(User::class);
        $users = $userRepo->findBy([], ['id' => 'DESC']);

        return $this->render('admin/users.html.twig', [
            'users' => $users,
        ]);
    }

    /**
     * @Route("/admin/boards/{page}", name="admin_boards", requirements={"page"="\d+"})
     */
    public function boards($page = 1, EntityManagerInterface $em): Response
    {
        $limit = 100;
        $boardRepo = $em->getRepository(Board::class);
        $boards = $boardRepo->getAllBoardsPaginator($page, $limit);

        $pagesCount = ceil($boards->count() / $limit);

        return $this->render('admin/boards.html.twig', [
            'boards' => $boards,
            'pagesCount' => $pagesCount,
            'currentPage' => $page,
        ]);
    }

    /**
     * @Route("/admin/scoreboards/{page}", name="admin_scoreboards", requirements={"page"="\d+"})
     */
    public function scoreboards($page = 1, EntityManagerInterface $em): Response
    {
        $limit = 100;
        $boardRepo = $em->getRepository(Live::class);
        $boards = $boardRepo->getAllBoardsPaginator($page, $limit);

        $pagesCount = ceil($boards->count() / $limit);

        return $this->render('admin/scoreboards.html.twig', [
            'boards' => $boards,
            'pagesCount' => $pagesCount,
            'currentPage' => $page,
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

    /**
     * @Route("/admin/polls", name="admin_polls")
     */
    public function polls(EntityManagerInterface $em): Response
    {
        $pollsRepo = $em->getRepository(QuickQuestion::class);
        $polls = $pollsRepo->findAll();

        return $this->render('admin/polls.html.twig', [
            'polls' => $polls,
        ]);
    }

    /**
     * @Route("/admin/pages", name="admin_pages")
     */
    public function pages(EntityManagerInterface $em): Response
    {
        $pagesRepo = $em->getRepository(Page::class);
        $pages = $pagesRepo->findAll();

        return $this->render('admin/pages/index.html.twig', [
            'pages' => $pages,
        ]);
    }

    /**
     * @Route("/admin/pages/create", name="admin_pages_create")
     */
    public function pagesCreate(EntityManagerInterface $em, Request $request): Response
    {
        $page = new Page();
        
        $form = $this->createFormBuilder($page)
            ->add('title', TextType::class)
            ->add('permalink', TextType::class)
            ->add('content', TextareaType::class, ['attr' => ['rows' => 10]])
            ->add('published', CheckboxType::class, ['required' => false])
            ->add('submit', SubmitType::class, ['label' => 'Save'])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $page = $form->getData();

            $em->persist($page);
            $em->flush();

            $this->addFlash('success', 'Page created!');
            return $this->redirectToRoute('admin_pages');
        }

        return $this->render('admin/pages/create.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/admin/pages/{page_id}/edit", name="admin_pages_edit")
     */
    public function pagesEdit(EntityManagerInterface $em, Request $request, int $page_id): Response
    {
        $pagesRepo = $em->getRepository(Page::class);
        $page = $pagesRepo->findOneBy(['id' => $page_id]);

        $form = $this->createFormBuilder($page)
            ->add('title', TextType::class)
            ->add('permalink', TextType::class)
            ->add('content', TextareaType::class, ['attr' => ['rows' => 10]])
            ->add('published', CheckboxType::class, ['required' => false])
            ->add('submit', SubmitType::class, ['label' => 'Save'])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $page = $form->getData();

            $em->persist($page);
            $em->flush();

            $this->addFlash('success', 'Page updated!');
            return $this->redirectToRoute('admin_pages_edit', ['page_id' => $page_id]);
        }

        return $this->render('admin/pages/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/admin/settings", name="admin_settings")
     */
    public function settings(EntityManagerInterface $em, Request $request): Response
    {
        $settingsRepo = $em->getRepository(AdminSettings::class);
        $settings = $settingsRepo->findAll();

        $default = [];

        if (!empty($settings)) {
            foreach ($settings as $setting) {
                $default[$setting->getName()] = $setting->getValue();
            }
        }
        
        $form = $this->createFormBuilder($default)
            ->add('script_head', TextareaType::class, ['attr' => ['rows' => 10], 'required' => false])
            ->add('script_ads', TextareaType::class, ['attr' => ['rows' => 5], 'required' => false])
            ->add('script_body_top', TextareaType::class, ['attr' => ['rows' => 10], 'required' => false])
            ->add('script_body_bottom', TextareaType::class, ['attr' => ['rows' => 10], 'required' => false])
            ->add('submit', SubmitType::class, ['label' => 'Save Settings'])
            ->getForm();

        $formBoardSettings = $this->createFormBuilder($default)
            ->add('board_premium_price', TextType::class, ['required' => true])
            ->add('board_quick_question', TextareaType::class, ['required' => false])
            ->add('submit', SubmitType::class, ['label' => 'Save'])
            ->getForm();

        $form->handleRequest($request);
        $formBoardSettings->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            
            $this->_saveSettings($data, $settingsRepo, $em);

            $this->addFlash('success_1', 'Settings updated!');
        }

        if ($formBoardSettings->isSubmitted() && $formBoardSettings->isValid()) {
            $data = $formBoardSettings->getData();
            $data = [
                'board_premium_price' => $data['board_premium_price'],
                'board_quick_question' => $data['board_quick_question']
            ];

            $this->_saveSettings($data, $settingsRepo, $em);

            $this->addFlash('success_2', 'Settings updated!');
        }

        return $this->render('admin/settings.html.twig', [
            'form' => $form->createView(),
            'formBoardSettings' => $formBoardSettings->createView(),
        ]);
    }

    /**
     * @Route("/admin/lost-boards", name="admin_lost_boards")
     */
    public function lostBoards(EntityManagerInterface $em): Response
    {
        $lostBoardRepo = $em->getRepository(LostBoard::class);
        $lostBoards = $lostBoardRepo->findAll();

        return $this->render('admin/lost-boards.html.twig', [
            'lostBoards' => $lostBoards,
        ]);
    }

    /**
     * @Route("/admin/orders", name="admin_orders")
     */
    public function orders(EntityManagerInterface $em): Response
    {
        $ordersRepo = $em->getRepository(Order::class);
        $orders = $ordersRepo->findAll();

        return $this->render('admin/orders.html.twig', [
            'orders' => $orders,
        ]);
    }

    /**
     * @Route("/admin/contact-us", name="admin_contact_us")
     */
    public function contactUs(EntityManagerInterface $em): Response
    {
        $contactRepo = $em->getRepository(Contact::class);
        $messages = $contactRepo->findBy([], ['id' => 'DESC']);

        return $this->render('admin/contact-us.html.twig', [
            'messages' => $messages,
        ]);
    }

    private function _saveSettings($data, $settingsRepo, $em)
    {
        foreach ($data as $name => $value) {
            $settingEntity = $settingsRepo->findOneBy(['name' => $name]);
            if (is_null($settingEntity)) {
                $settingEntity = new AdminSettings();
                $settingEntity->setName($name);
                $settingEntity->setValue($value);
            } else {
                $settingEntity->setValue($value);
            }

            $em->persist($settingEntity);
        }

        $em->flush();
    }
}
