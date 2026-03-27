<?php

declare(strict_types = 1);

namespace App\Service\Packing;

use App\Entity\PackingCacheItem;
use App\Entity\PackingCacheKey;
use App\Entity\PackingProductSignature;
use App\Repository\PackingCacheKeyRepository;
use App\Repository\PackingProductSignatureRepository;

final class DoctrinePackingCalculationCacheStore implements PackingCalculationCacheStoreInterface
{
    public function __construct(
        private PackingCacheKeyRepository $cacheKeyRepository,
        private PackingProductSignatureRepository $signatureRepository,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findResultByHash(string $requestHash): ?array
    {
        $cacheKey = $this->cacheKeyRepository->findOneByRequestHash($requestHash);
        if (!$cacheKey instanceof PackingCacheKey) {
            return null;
        }

        $cacheKey->registerHit();
        $this->cacheKeyRepository->save($cacheKey);

        return $cacheKey->getResultPayload();
    }

    /**
     * @param array<int, array{width: int, height: int, length: int, weight: int, quantity: int}> $groupedProducts
     * @param array<string, mixed> $resultPayload
     */
    public function saveResult(string $requestHash, array $groupedProducts, array $resultPayload): void
    {
        $cacheKey = $this->cacheKeyRepository->findOneByRequestHash($requestHash);
        if (!$cacheKey instanceof PackingCacheKey) {
            $cacheKey = new PackingCacheKey($requestHash, $resultPayload);
        } else {
            $cacheKey->refreshResult($resultPayload);
        }

        $items = [];
        foreach ($groupedProducts as $group) {
            $signatureHash = \hash(
                'sha256',
                \sprintf('%d:%d:%d:%d', $group['width'], $group['height'], $group['length'], $group['weight']),
            );
            $signature = $this->signatureRepository->findOneBySignatureHash($signatureHash);
            if (!$signature instanceof PackingProductSignature) {
                $signature = new PackingProductSignature(
                    signatureHash: $signatureHash,
                    width: $group['width'],
                    height: $group['height'],
                    length: $group['length'],
                    weight: $group['weight'],
                );
                $this->signatureRepository->save($signature);
            }

            $items[] = new PackingCacheItem(
                productSignature: $signature,
                quantity: $group['quantity'],
            );
        }

        $cacheKey->replaceItems(...$items);
        $this->cacheKeyRepository->save($cacheKey);
    }
}
