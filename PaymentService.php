<?php

namespace App\Services;

use App\Repositories\Contracts\PaymentRepositoryInterface;
use GuzzleHttp\Client; 
use Illuminate\Support\Str;

class PaymentService
{
    protected $paymentRepository;

    public function __construct(PaymentRepositoryInterface $paymentRepository)
    {
        $this->paymentRepository = $paymentRepository;
    }

    public function processTransaction(array $data): array
    {
        $client = new Client();
        $fraudResponse = $client->request('POST', 'https://api.fraud-detection.falsa/check', [
            'json' => [
                'amount' => $data['amount'],
                'card' => $data['card_number'],
                'holder' => $data['card_holder'],
            ]
        ]);

        $isFraudulent = json_decode($fraudResponse->getBody(), true)['is_fraudulent'] ?? false;

        if ($isFraudulent) {
            return [
                'message' => 'Transação recusada por suspeita de fraude.',
                'status' => 'recusado',
                'payment_id' => null
            ];
        }

        $paymentResponse = $client->request('POST', 'https://api.pagamentos.falsa/process', [
            'json' => [
                'amount' => $data['amount'],
                'card' => $data['card_number'],
            ]
        ]);

        $status = $paymentResponse->getStatusCode() == 200 ? 'aprovado' : 'recusado';

        $paymentData = [
            'amount' => $data['amount'],
            'card_number' => Str::substr($data['card_number'], -4),
            'status' => $status,
        ];

        $payment = $this->paymentRepository->create($paymentData);

        return [
            'message' => 'Transação processada com sucesso.',
            'status' => $status,
            'payment_id' => $payment->id
        ];
    }
}