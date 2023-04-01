<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class PaypalPaymentService
{
    protected $client;
    protected $params;

    public function __construct(HttpClientInterface $client, ParameterBagInterface $params)
    {
        $this->client = $client;
        $this->params = $params;
    }

    public function createOrder($price)
    {
        $paypalUrl = $this->params->get('paypal_url');
        $token = $this->generateAccessToken();

        $response = $this->client->request('POST', $paypalUrl . '/v2/checkout/orders', [
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $token,
            ],
            'body' => json_encode([
                'intent' => 'CAPTURE',
                'purchase_units' => [
                    [
                        'amount' => [
                            'currency_code' => 'USD',
                            'value' => $price
                        ]
                    ]
                ]
            ]),
        ]);

        if ($response->getStatusCode() == 200 || $response->getStatusCode() == 201) {
            return json_decode($response->getContent(), true);
        } else {
            return null;
        }
    }

    public function capturePayment(string $orderId)
    {
        $paypalUrl = $this->params->get('paypal_url');
        $token = $this->generateAccessToken();

        $response = $this->client->request('POST', $paypalUrl . '/v2/checkout/orders/'.$orderId.'/capture', [
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $token,
            ]
        ]);

        if ($response->getStatusCode() == 200 || $response->getStatusCode() == 201) {
            return json_decode($response->getContent(), true);
        } else {
            return $response->getInfo();
        }
    }

    public function generateAccessToken()
    {
        $paypalUrl = $this->params->get('paypal_url');
        $paypalClientId = $this->params->get('paypal_client_id');
        $paypalAppSecret = $this->params->get('paypal_app_secret');
        
        $response = $this->client->request('POST', $paypalUrl . '/v1/oauth2/token', [
            'headers' => [
                'Authorization: Basic ' . base64_encode($paypalClientId.':'.$paypalAppSecret),
            ],
            'body' => 'grant_type=client_credentials'
        ]);

        if ($response->getStatusCode() == 200 || $response->getStatusCode() == 201) {
            $data = json_decode($response->getContent(), true);
            return $data['access_token'];
        } else {
            return null;
        }
    }
}