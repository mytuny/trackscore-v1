<?php

namespace App\Controller;

use App\Entity\Board;
use App\Entity\Order;
use App\Entity\OrderPayment;
use App\Entity\OrderProduct;
use App\Service\PaypalPaymentService;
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
    public function create(Request $request, PaypalPaymentService $paypal): Response
    {
        if (!$request->isXmlHttpRequest()) {
            $this->createNotFoundException();
        }

        $body = json_decode($request->getContent(), true);
        $price = $body['value'] ?? 0; // default price = 0 !!

        $order = $paypal->createOrder($price);

        return $this->json($order);
    }

    /**
     * @Route("/order/capture/{orderId}", name="order_capture", methods={"POST"})
     */
    public function capture(string $orderId, Request $request, PaypalPaymentService $paypal): Response
    {
        if (!$request->isXmlHttpRequest()) {
            $this->createNotFoundException();
        }

        $body = json_decode($request->getContent(), true);
        $boardId = $body['boardId'] ?? null;
        
        $data = $paypal->capturePayment($orderId);

        $this->saveOrder($data, $boardId);

        return $this->json($data);
    }

    /**
     * @Route("/order/success", name="order_success")
     */
    public function success(Request $request): Response
    {
        $id = $request->query->get('board');
        $token = $request->query->get('token');

        if (!$this->isCsrfTokenValid("payment_success", $token)) {
            throw $this->createAccessDeniedException("Access denied");
        }

        $board = $this->em->getRepository(Board::class)->findOneBy(['id' => $id]);

        if (!$board) {
            throw $this->createNotFoundException('Invalid Board');
        }

        $board->setPremium(true);

        $entityManager = $this->doctrine->getManager();
        $entityManager->persist($board);
        $entityManager->flush();

        return $this->render('order/success.html.twig', [
            'board' => $board,
        ]);
    }

    private function saveOrder($data, $boardId)
    {
        $transaction = $data['purchase_units'][0]['payments']['captures'][0];

        $product = new OrderProduct();
        $product->setProductType('board-premium');
        $product->setProductId((int) $boardId);
        $product->setPrice((float) $transaction['amount']['value']);
        $product->setQuantity(1);
        
        $payment = new OrderPayment();
        $payment->setAmount((float) $transaction['amount']['value']);
        $payment->setCurrency($transaction['amount']['currency_code']);
        $payment->setTransactionId($transaction['id']);
        $payment->setPayerId($data['payer']['payer_id']);
        $payment->setPaymentMethod('paypal');
        $payment->setPaymentData(json_encode($data));
        
        $order = new Order();
        $order->setStatus($data['status']);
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
}
