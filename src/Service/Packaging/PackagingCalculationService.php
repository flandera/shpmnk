<?php

declare(strict_types = 1);

namespace App\Service\Packaging;

use App\Service\Packing\BinPackingClientInterface;
use App\Service\Packing\PackingCalculationCacheStoreInterface;
use InvalidArgumentException;

final class PackagingCalculationService
{
    /**
     * @var array<int, array{id: string, width: int, length: int, depth: int, maxWeight: int}>
     */
    private array $containers;

    /**
     * @param array<int, array<string, mixed>> $containers
     */
    public function __construct(
        private BinPackingClientInterface $client,
        private PackingCalculationCacheStoreInterface $cacheStore,
        array $containers,
    ) {
        $this->containers = $this->normalizeContainers($containers);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function calculateSmallestSingleBox(array $payload): array
    {
        $products = $this->normalizeProducts($payload['products'] ?? null);
        $groupedProducts = $this->groupProducts($products);
        $requestHash = $this->buildCanonicalRequestHash($groupedProducts);

        $cached = $this->cacheStore->findResultByHash($requestHash);
        if (\is_array($cached)) {
            $cached['cacheHit'] = true;
            $cached['source'] = 'cache';

            return $cached;
        }

        $items = [];
        foreach ($products as $index => $product) {
            $items[] = [
                'id' => \sprintf('item-%d', $index + 1),
                'width' => $product['width'],
                'length' => $product['length'],
                'depth' => $product['height'],
                'weight' => $product['weight'],
            ];
        }

        $candidateContainers = $this->containers;
        \usort($candidateContainers, static function (array $a, array $b): int {
            $volumeA = $a['width'] * $a['length'] * $a['depth'];
            $volumeB = $b['width'] * $b['length'] * $b['depth'];
            if ($volumeA !== $volumeB) {
                return $volumeA <=> $volumeB;
            }

            return $a['maxWeight'] <=> $b['maxWeight'];
        });

        $calculationSource = 'remote';
        foreach ($candidateContainers as $container) {
            $providerResponse = $this->client->pack($container, $items);
            $responseSource = $this->readCalculationSource($providerResponse);
            if ($responseSource === 'fallback') {
                $calculationSource = 'fallback';
            }

            if (!$this->isSingleBoxFit($providerResponse, \count($items), $container['id'])) {
                continue;
            }

            $result = [
                'status' => 'ok',
                'box' => [
                    'id' => $container['id'],
                    'width' => $container['width'],
                    'height' => $container['depth'],
                    'length' => $container['length'],
                    'maxWeight' => $container['maxWeight'],
                ],
                'cacheHit' => false,
                'source' => $responseSource,
            ];

            $this->cacheStore->saveResult($requestHash, $groupedProducts, $result);

            return $result;
        }

        $result = [
            'status' => 'no_single_box_found',
            'box' => null,
            'cacheHit' => false,
            'source' => $calculationSource,
        ];
        $this->cacheStore->saveResult($requestHash, $groupedProducts, $result);

        return $result;
    }

    /**
     * @param array<string, mixed> $response
     */
    private function readCalculationSource(array $response): string
    {
        $source = $response['source'] ?? null;
        if ($source === 'fallback') {
            return 'fallback';
        }

        return 'remote';
    }

    /**
     * @param array<int, array{width: int, height: int, length: int, weight: int}> $products
     *
     * @return array<int, array{width: int, height: int, length: int, weight: int, quantity: int}>
     */
    private function groupProducts(array $products): array
    {
        $grouped = [];
        foreach ($products as $product) {
            $key = \sprintf(
                '%d:%d:%d:%d',
                $product['width'],
                $product['height'],
                $product['length'],
                $product['weight'],
            );

            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'width' => $product['width'],
                    'height' => $product['height'],
                    'length' => $product['length'],
                    'weight' => $product['weight'],
                    'quantity' => 0,
                ];
            }

            ++$grouped[$key]['quantity'];
        }

        \ksort($grouped);

        return \array_values($grouped);
    }

    /**
     * @param array<int, array{width: int, height: int, length: int, weight: int, quantity: int}> $groupedProducts
     */
    private function buildCanonicalRequestHash(array $groupedProducts): string
    {
        $containers = $this->containers;
        \usort($containers, static function (array $a, array $b): int {
            return [$a['id'], $a['width'], $a['depth'], $a['length'], $a['maxWeight']]
                <=>
                [$b['id'], $b['width'], $b['depth'], $b['length'], $b['maxWeight']];
        });

        $canonicalPayload = [
            'groupedProducts' => $groupedProducts,
            'containers' => $containers,
        ];

        return \hash('sha256', (string) \json_encode($canonicalPayload, \JSON_THROW_ON_ERROR));
    }

    /**
     * @param array<string, mixed> $response
     */
    private function isSingleBoxFit(array $response, int $expectedItemCount, string $containerId): bool
    {
        $packedContainers = $response['packedContainers'] ?? null;
        $unpackedItems = $response['unpackedItems'] ?? null;
        if (!\is_array($packedContainers) || !\is_array($unpackedItems)) {
            return false;
        }
        if ($unpackedItems !== []) {
            return false;
        }
        if (\count($packedContainers) !== 1) {
            return false;
        }

        $firstContainer = $packedContainers[0] ?? null;
        if (!\is_array($firstContainer)) {
            return false;
        }
        if (($firstContainer['containerId'] ?? null) !== $containerId) {
            return false;
        }

        $items = $firstContainer['items'] ?? null;
        if (!\is_array($items)) {
            return false;
        }

        return \count($items) === $expectedItemCount;
    }

    /**
     * @return array<int, array{width: int, height: int, length: int, weight: int}>
     */
    private function normalizeProducts(mixed $productsInput): array
    {
        if (!\is_array($productsInput) || $productsInput === []) {
            throw new InvalidArgumentException('Field "products" must be a non-empty array.');
        }

        $products = [];
        foreach ($productsInput as $index => $product) {
            if (!\is_array($product)) {
                throw new InvalidArgumentException(\sprintf('Product at index %d must be an object.', $index));
            }
            /** @var array<string, mixed> $product */

            $products[] = [
                'width' => $this->readPositiveInt($product, 'width', $index),
                'height' => $this->readPositiveInt($product, 'height', $index),
                'length' => $this->readPositiveInt($product, 'length', $index),
                'weight' => $this->readPositiveInt($product, 'weight', $index),
            ];
        }

        foreach ($products as &$product) {
            $dimensions = [$product['width'], $product['height'], $product['length']];
            \sort($dimensions);
            $product['width'] = $dimensions[0];
            $product['height'] = $dimensions[1];
            $product['length'] = $dimensions[2];
        }
        unset($product);

        \usort($products, static function (array $a, array $b): int {
            return [$a['width'], $a['height'], $a['length'], $a['weight']]
                <=>
                [$b['width'], $b['height'], $b['length'], $b['weight']];
        });

        return $products;
    }

    /**
     * @param array<int, array<string, mixed>> $containers
     *
     * @return array<int, array{id: string, width: int, length: int, depth: int, maxWeight: int}>
     */
    private function normalizeContainers(array $containers): array
    {
        if ($containers === []) {
            throw new InvalidArgumentException('App packing containers configuration cannot be empty.');
        }

        $normalized = [];
        foreach ($containers as $index => $container) {
            $id = $container['id'] ?? null;
            if (!\is_string($id) || $id === '') {
                throw new InvalidArgumentException(
                    \sprintf('Configured container at index %d has invalid "id".', $index),
                );
            }

            $normalized[] = [
                'id' => $id,
                'width' => $this->readPositiveInt($container, 'width'),
                'length' => $this->readPositiveInt($container, 'length'),
                'depth' => $this->readPositiveInt($container, 'height'),
                'maxWeight' => $this->readPositiveInt($container, 'maxWeight'),
            ];
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $source
     */
    private function readPositiveInt(array $source, string $field, ?int $index = null): int
    {
        $value = $source[$field] ?? null;
        if (!\is_int($value) || $value <= 0) {
            if ($index === null) {
                throw new InvalidArgumentException(\sprintf('Field "%s" must be a positive integer.', $field));
            }

            throw new InvalidArgumentException(
                \sprintf('Field "products[%d].%s" must be a positive integer.', $index, $field),
            );
        }

        return $value;
    }
}
