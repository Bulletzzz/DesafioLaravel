<?php

namespace Tests\Feature;

use App\Services\PaymentService;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentFraudTest extends TestCase
{
    use RefreshDatabase;

    public function test_fraudulent_transaction_is_refused()
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['is_fraudulent' => true])),
            new Response(200, [], json_encode([])),
        ]);

        $handler = HandlerStack::create($mock);
        $client = new Client(['handler' => $handler]);

        $repositoryMock = \Mockery::mock(PaymentRepositoryInterface::class);
        $repositoryMock->shouldReceive('create')->never(); 

        $paymentService = new PaymentService($repositoryMock);
        $this->app->instance(PaymentService::class, $paymentService);

        $data = [
            'amount' => 10.00,
            'card_number' => '1234567890123456',
            'card_holder' => 'Teste Fraudulento',
        ];

        $response = $this->postJson('/payment/process', $data);

        $response->assertStatus(200);
        $response->assertJson([
            'message' => 'Transação recusada por suspeita de fraude.',
            'status' => 'recusado',
            'payment_id' => null,
        ]);

        $this->assertDatabaseCount('payments', 0);
    }
}