<?php

namespace App\Controller;

use App\Entity\AdminSettings;
use App\Entity\Board;
use App\Entity\Feedback;
use App\Entity\Leaderboard;
use App\Entity\LostBoard;
use App\Entity\Page;
use App\Entity\Player;
use App\Entity\User;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use SplFileInfo;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\JsonResponse;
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

        return $this->render('admin/index.html.twig', [
            'usersCount' => $usersCount,
            'boardsCount' => $boardsCount,
            'feedbacksCount' => $feedbacksCount,
            'lostBoardsCount' => $lostBoardsCount,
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
     * @Route("/admin/boards/{page}", name="admin_boards", requirements={"page"="\d+"})
     */
    public function boards($page = 1, EntityManagerInterface $em): Response
    {
        $limit = 100;
        $boardRepo = $em->getRepository(Board::class);
        // $boards = $boardRepo->findBy([], ['createdAt' => 'desc'], $limit, ($limit * ($page-1)));
        $boards = $boardRepo->getAllBoardsPaginator($page, $limit);

        $pagesCount = ceil($boards->count() / $limit);

        return $this->render('admin/boards.html.twig', [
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
            ->add('submit', SubmitType::class, ['label' => 'Save Settings
            '])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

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

            $this->addFlash('success', 'Settings updated!');
        }

        return $this->render('admin/settings.html.twig', [
            'settings' => $settings,
            'form' => $form->createView(),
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
     * @Route("/admin/uploads", name="admin_uploads")
     */
    public function uploads(EntityManagerInterface $em): Response
    {
        $playersRepo = $em->getRepository(Player::class);
        $players = $playersRepo->matching(
            Criteria::create()->where(
                Criteria::expr()->neq('image', NULL)
            )
        );

        return $this->render('admin/uploads.html.twig', [
            'players' => $players,
        ]);
    }

    /**
     * @Route("/admin/uploads/{playerId}/update", name="admin_update_player_image", methods={"PUT"})
     */
    public function updatePlayerImage($playerId, EntityManagerInterface $em): JsonResponse
    {
        $playersRepo = $em->getRepository(Player::class);
        $player = $playersRepo->findOneBy(['id' => $playerId]);

        $path = $this->getParameter('uploads_dir') . '/' . $player->getImage();
        $image = new File($path);

        $url = 'https://upload.imagekit.io/api/v1/files/upload';
        $publicKey = 'public_s528OgZKkeuOsZUxSHkPI2YBJDw=';
        $privateKey = 'private_nNhu8MnKgXV86pJkDzS2JoH15uk=';

        $uniqueFilename = $player->getImage();

        $env = $this->getParameter('kernel.environment');

        $formData = [
            'file' => curl_file_create($image->getRealPath()),
            'fileName' => $uniqueFilename,
            'folder' => $env . '/player'
        ];
        
        $headers = array(
            "Content-Type: multipart/form-data",
            "Authorization: Basic " . base64_encode($privateKey.':'.$publicKey)
        );

        $ch = curl_init();
        $options = array(
            CURLOPT_URL => $url,
            CURLOPT_HEADER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $formData,
            CURLOPT_INFILESIZE => $image->getSize(),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_SSL_VERIFYPEER => false
        );

        curl_setopt_array($ch, $options);
        $response = curl_exec($ch);

        if (!curl_error($ch)) {
            $info = curl_getinfo($ch);
            if ($info['http_code'] == 200) {
                list($header, $body) = explode("\r\n\r\n", $response, 2);
                $data = json_decode($body, true);
                $player->setImage($data['url']);

                $em->persist($player);
                $em->flush();

                return $this->json([
                    'playerId' => $playerId,
                    'image' => $player->getImage()
                ]);
            } else {
                return $this->json([
                    "error" => "HTTP Code " . $info['http_code']
                ]);
            }
        } else {
            return $this->json([
                "error" => "cURL Error"
            ]);
        }

        curl_close($ch);
    }
}
