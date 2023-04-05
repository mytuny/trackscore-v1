<?php

namespace App\Controller;

use App\Entity\PasswordResetToken;
use App\Entity\User;
use App\Repository\PasswordResetTokenRepository;
use App\Security\LoginFormAuthenticator;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Http\Authentication\UserAuthenticatorInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints\Length;

class SecurityController extends AbstractController
{
    private $doctrine;

    public function __construct(ManagerRegistry $doctrine) {
        $this->doctrine = $doctrine;
    }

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
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, UserAuthenticatorInterface $userAuthenticator, LoginFormAuthenticator $authenticator, EntityManagerInterface $entityManager): Response
    {
        $user = new User();

        $builder = $this->createFormBuilder($user)
            ->add('email', EmailType::class)
            ->add('password', RepeatedType::class, [
                'type' => PasswordType::class,
                'invalid_message' => 'The password fields must match.',
                'required' => true,
                'first_options' => ['label' => 'Password'],
                'second_options' => ['label' => 'Confirm Password'],
                'constraints' => [
                    new Length(['min' => 6]),
                ]
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Register'
            ]);

        $form = $builder->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $user->setPassword(
                $userPasswordHasher->hashPassword(
                    $user,
                    $form->get('password')->getData()
                )
            );

            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Welcome aboard!');
            $this->addFlash('event', 'sign_up');

            return $userAuthenticator->authenticateUser(
                $user,
                $authenticator,
                $request
            );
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

            $userRepo = $this->doctrine->getRepository(User::class);
            $user = $userRepo->findOneBy(['email' => $recipient]);

            if (!$user) {
                $this->addFlash('error', 'Uknown user');
                return $this->redirectToRoute('password_reset');
            }

            // 2. Clear previous tokens if any
            $tokenRepo = $this->doctrine->getRepository(PasswordResetToken::class);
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

            $entityManager = $this->doctrine->getManager();
            $entityManager->persist($passwordResetToken);
            $entityManager->flush();

            // 3. Send an email with the reset link :)

            try {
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

                $this->addFlash('success', "We've just sent a link to reset your password. Please follow the instructions in the email to reset your password.");
            } catch(\Exception $e) {
                $this->addFlash('error', 'Something went wrong! could not send email.');
            } 
        }

        return $this->render('security/password-reset.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/password-reset/{token}", name="password_reset_create")
     */
    public function passwordResetCreate(Request $request, $token, UserPasswordHasherInterface $userPasswordHasher, ManagerRegistry $doctrine)
    {
        $entityManager = $doctrine->getManager();
        $passwordResetToken = $doctrine->getRepository(PasswordResetToken::class)
            ->findOneBy(['token' => $token]);

        if (!$passwordResetToken) {
            throw $this->createNotFoundException('Invalid Token');
        }

        $user = $passwordResetToken->getUser();

        $form = $this->createFormBuilder()
            ->add('password', RepeatedType::class, [
                'type' => PasswordType::class,
                'invalid_message' => 'The password fields must match.',
                'required' => true,
                'first_options' => ['label' => 'Password'],
                'second_options' => ['label' => 'Confirm Password'],
                'constraints' => [
                    new Length(['min' => 6]),
                ]
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Reset'
            ])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted()&& $form->isValid()) {
            $newPassword = $form->get('password')->getData();
            $hash = $userPasswordHasher->hashPassword($user, $newPassword);

            $user->setPassword($hash);

            $entityManager->remove($passwordResetToken);
            $entityManager->flush();

            $this->addFlash('success', 'Congratulations! Your password has been successfully updated. You can now log in using your new password.');

            return $this->redirectToRoute('login');
        }

        return $this->render('security/password-reset-create.html.twig', [
            'form' => $form->createView(),
            'email' => $user->getEmail(),
        ]);
    }
}
