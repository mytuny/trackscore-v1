<?php

namespace App\Controller;

use App\Entity\PasswordResetToken;
use App\Entity\User;
use App\Repository\PasswordResetTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Uid\Uuid;

class SecurityController extends AbstractController
{
    /**
     * @Route("/login", name="login")
     */
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // if ($this->getUser()) {
        //     return $this->redirectToRoute('target_path');
        // }

        // get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();
        // last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', ['last_username' => $lastUsername, 'error' => $error]);
    }

    /**
     * @Route("/logout", name="logout")
     */
    public function logout()
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    /**
     * @Route("/register", name="register")
     */
    public function register(Request $request, UserPasswordEncoderInterface $passwordEncoder): Response
    {
        $user = new User();
        $entityManager = $this->getDoctrine()->getManager();

        $builder = $this->createFormBuilder($user)
            ->add('email', EmailType::class)
            ->add('password', PasswordType::class);

        $builder->addEventListener(
            FormEvents::PRE_SUBMIT,
            function (FormEvent $event) use ($entityManager) {
                $data = $event->getData();
                // $form = $event->getForm();
                $email = $data['email'];
                $userRepo = $entityManager->getRepository(User::class);
                if ($userRepo->findOneBy(['email' => $email])) {
                    $this->addFlash('error', 'User already exist');
                }
            }
        );

        $form = $builder->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($request->get('passVerif') != $user->getPassword()) {
                $this->addFlash('error', 'Passwords should match!');
                return $this->redirectToRoute('register');
            }

            $hash = $passwordEncoder->encodePassword($user, $user->getPassword());

            $user->setPassword($hash);

            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Welcome aboard! Please sign in.');

            return $this->redirectToRoute('login');
        }

        return $this->render('security/register.html.twig', [
            'form' => $form->createView(),
            'user' => $user,
        ]);
    }

    /**
     * @Route("/password-reset", name="password_reset")
     */
    public function passwordReset(Request $request, EntityManagerInterface $em, MailerInterface $mailer): Response
    {
        $form = $this->createFormBuilder()->add('email', EmailType::class)->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted()&& $form->isValid()) {
            $recipient = $form->get('email')->getData();


            // 1. Generate Reset Link With Single-use Token

            $userRepo = $this->getDoctrine()->getRepository(User::class);
            $user = $userRepo->findOneBy(['email' => $recipient]);

            // 2. Clear previous tokens if any
            $tokenRepo = $this->getDoctrine()->getRepository(PasswordResetToken::class);
            $oldTokens = $tokenRepo->findBy(['user' => $user->getId()]);

            if ($oldTokens) {
                foreach ($oldTokens as $oldToken) {
                    $em->remove($oldToken);
                }
                $em->flush();
            }

            $token = Uuid::fromString(Uuid::v1());

            $passwordResetToken = new PasswordResetToken();
            $passwordResetToken->setToken($token);
            $passwordResetToken->setUser($user);

            $entityManager = $this->getDoctrine()->getManager();
            $entityManager->persist($passwordResetToken);
            $entityManager->flush();

            // 3. Send an email with the reset link :)

            $link = $this->generateUrl('password_reset_create', ['token' => $token], UrlGenerator::ABSOLUTE_URL);
            $email = (new TemplatedEmail())
                ->from('no-reply@trackscore.online')
                ->to($recipient)
                ->subject('Password Reset | Track Score Online')
                ->htmlTemplate('emails/password-reset.html.twig')
                ->context([
                    'link' => $link,
                    'year' => date('Y'),
                ]);

            $mailer->send($email);

            $this->addFlash('success', "We've sent a reset link straight to your inbox!");
        } else {
            // $errors = $form->getErrors();
            $this->addFlash('error', 'Something went wrong!');
        }

        return $this->render('security/password-reset.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/password-reset/{token}", name="password_reset_create")
     */
    public function passwordResetCreate(Request $request, $token, UserPasswordEncoderInterface $passwordEncoder, ManagerRegistry $doctrine)
    {
        $entityManager = $doctrine->getManager();
        $passwordResetToken = $doctrine->getRepository(PasswordResetToken::class)
            ->findOneBy(['token' => $token]);

        if (!$passwordResetToken) {
            throw $this->createNotFoundException('Invalid Token');
        }

        $user = $passwordResetToken->getUser();

        $form = $this->createFormBuilder()
            ->add('password', PasswordType::class)
            ->add('passVerif', PasswordType::class)
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted()&& $form->isValid()) {
            $newPassword = $form->get('password')->getData();
            $hash = $passwordEncoder->encodePassword($user, $newPassword);

            $user->setPassword($hash);

            $entityManager->remove($passwordResetToken);
            $entityManager->flush();

            $this->addFlash('success', 'Your password has been modified successfully! Use it to sign in from now on');

            return $this->redirectToRoute('login');
        }

        return $this->render('security/password-reset-create.html.twig', [
            'form' => $form->createView(),
            'email' => $user->getEmail(),
        ]);
    }
}
