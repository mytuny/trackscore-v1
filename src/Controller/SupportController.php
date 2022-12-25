<?php

namespace App\Controller;

use App\Entity\SupportTicket;
use App\Entity\SupportTicketMessage;
use App\Entity\User;
use App\Form\SupportTicketMessageType;
use App\Form\SupportTicketType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class SupportController extends AbstractController
{

    /**
     * @Route("/support", name="support")
     */
    public function index(): Response
    {
        $user = $this->getUser();
        $tickets = $user->getSupportTickets();

        return $this->render('support/index.html.twig', [
            'tickets' => $tickets,
        ]);
    }

    /**
     * @Route("/support/create", name="support_ticket_create")
     */
    public function ticketCreate(Request $request): Response
    {
        $ticket = new SupportTicket();
        $message = new SupportTicketMessage();

        $ticket->setStatus('open');
        $ticket->setUser($this->getUser());

        $form = $this->createForm(SupportTicketType::class, $ticket);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ticket = $form->getData();

            $msg = $request->request->get('support_ticket');
            $msg = $msg['ticket_message']['message'];

            $message->setMessage($msg);
            $message->setTicket($ticket);
            $message->setUser($this->getUser());
            $ticket->addSupportTicketMessage($message);

            $entityManager = $this->getDoctrine()->getManager();
            $entityManager->persist($ticket);
            $entityManager->flush();

            $this->addFlash('success', 'Support ticket created!');
            return $this->redirectToRoute('support_ticket', ['ticketId' => $ticket->getId()]);
        }

        return $this->render('support/create.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/support/ticket/{ticketId}", name="support_ticket")
     */
    public function ticket(int $ticketId, EntityManagerInterface $em, Request $request): Response
    {
        if (!is_int($ticketId)) {
            throw $this->createNotFoundException();
        }

        $ticket = $em->getRepository(SupportTicket::class)->findOneBy(['id' => $ticketId]);

        $formSupportMessage = $this->createForm(SupportTicketMessageType::class);
        $formSupportMessage->add('submit', SubmitType::class, ['label' => 'Send']);

        $formSupportMessage->handleRequest($request);

        if ($formSupportMessage->isSubmitted() && $formSupportMessage->isValid()) {
            $message = $formSupportMessage->getData();
            $message->setUser($this->getUser());
            $message->setTicket($ticket);

            $entityManager = $this->getDoctrine()->getManager();
            $entityManager->persist($message);
            $entityManager->flush();

            $this->addFlash('success', 'Message sent!');
            return $this->redirectToRoute('support_ticket', ['ticketId' => $ticketId]);
        }

        return $this->render('support/ticket.html.twig', [
            'ticket' => $ticket,
            'formSupportMessage' => $formSupportMessage->createView(),
        ]);
    }
}
