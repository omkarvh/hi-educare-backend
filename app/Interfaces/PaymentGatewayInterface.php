<?php

namespace App\Interfaces;

interface PaymentGatewayInterface
{
    public function createOrder(float $amount, string $currency, string $receipt, array $notes): array;
    public function verifyWebhookSignature(string $payload, string $signature): bool;
    public function verifyPayment(array $paymentData): bool;
}
