<?php

namespace App\Domain\Strategy;

interface ReceiptStrategyInterface
{
    public function build(array $payload, ?int $id = null): array;
}