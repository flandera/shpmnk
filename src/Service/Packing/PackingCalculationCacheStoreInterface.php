<?php

declare(strict_types = 1);

namespace App\Service\Packing;

interface PackingCalculationCacheStoreInterface
{
    /**
     * @return array<string, mixed>|null
     */
    public function findResultByHash(string $requestHash): ?array;

    /**
     * @param array<int, array{width: int, height: int, length: int, weight: int, quantity: int}> $groupedProducts
     * @param array<string, mixed> $resultPayload
     */
    public function saveResult(string $requestHash, array $groupedProducts, array $resultPayload): void;
}
