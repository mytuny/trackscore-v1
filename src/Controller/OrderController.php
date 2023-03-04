<?php

namespace App\Controller;

use App\Entity\Board;
use App\Entity\Order;
use App\Entity\OrderPayment;
use App\Entity\OrderProduct;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class OrderController extends AbstractController
{
    protected $em;
    protected $repository;
    protected $doctrine;

    public function __construct(EntityManagerInterface $em, ManagerRegistry $doctrine)
    {
        $this->em = $em;
        $this->repository = $em->getRepository(Order::class);
        $this->doctrine = $doctrine;
    }

    /**
     * @Route("/order/create", name="order_create", methods={"POST"})
     */
    public function create(Request $request): Response
    {
        if (!$request->isXmlHttpRequest()) {
            $this->createNotFoundException();
        }

        $data = json_decode($request->getContent(), true);

        $product = new OrderProduct();
        $product->setProductType('board-premium');
        $product->setProductId((int) $data['board']);
        $product->setPrice(2.9);
        $product->setQuantity(1);
        
        $payment = new OrderPayment();
        $payment->setAmount(2.9);
        $payment->setCurrency('USD');
        $payment->setPayerId($data['payment']['payerID']);
        $payment->setPaymentMethod('paypal');
        $payment->setPaymentData(json_encode($data['payment']));
        
        $order = new Order();
        $order->setStatus('approved');
        $order->addOrderProduct($product);
        $order->addOrderPayment($payment);

        $entityManager = $this->doctrine->getManager();
        $entityManager->persist($order);
        $entityManager->persist($product);
        $entityManager->persist($payment);

        $entityManager->flush();

        return $this->json([
            'orderId' => $order->getId(),
        ]);
    }

    /**
     * @Route("/order/{id}/success", name="order_success")
     */
    public function success(int $id, Request $request): Response
    {
        $token = $request->query->get('token');

        if (!$this->isCsrfTokenValid("payment_success", $token)) {
            throw $this->createAccessDeniedException("Access denied");
        }

        $order = $this->em->getRepository(Order::class)->findOneBy(['id' => $id]);

        if (!$order) {
            throw $this->createNotFoundException('Invalid Order');
        }

        $product = $order->getOrderProducts()->first();

        $board = $this->em->getRepository(Board::class)->findOneBy(['id' => $product->getProductId()]);

        if (!$board) {
            throw $this->createNotFoundException('Something went wrong!');
        }

        $board->setPremium(true);

        $entityManager = $this->doctrine->getManager();
        $entityManager->persist($board);
        $entityManager->flush();

        return $this->render('order/success.html.twig', [
            'order' => $order,
            'board' => $board,
        ]);
    }
}
