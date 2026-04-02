<?php

declare(strict_types = 1);

namespace App\Tests\Service\Packaging;

use App\Service\Packing\BinPackingClientInterface;
use App\Service\Packing\PackingCalculationCacheStoreInterface;
use App\Service\Packaging\PackagingCalculationService;
use PHPUnit\Framework\TestCase;

final class PackagingCalculationServiceTest extends TestCase
{
    public function testReturnsSmallestSingleBox(): void
    {
        $client = $this->createMock(BinPackingClientInterface::class);
        $cacheStore = $this->createMock(PackingCalculationCacheStoreInterface::class);

        $cacheStore
            ->expects(self::once())
            ->method('findResultByHash')
            ->willReturn(null);

        $cacheStore
            ->expects(self::once())
            ->method('saveResult');

        $client
            ->expects(self::once())
            ->method('pack')
            ->willReturn([
                'packedContainers' => [
                    [
                        'containerId' => 'small',
                        'items' => [
                            ['itemId' => 'item-1'],
                        ],
                    ],
                ],
                'unpackedItems' => [],
            ]);

        $service = new PackagingCalculationService(
            client: $client,
            cacheStore: $cacheStore,
            containers: [
                ['id' => 'small', 'width' => 100, 'height' => 100, 'length' => 100, 'maxWeight' => 1000],
                ['id' => 'large', 'width' => 200, 'height' => 200, 'length' => 200, 'maxWeight' => 1000],
            ],
        );

        $result = $service->calculateSmallestSingleBox([
            'products' => [
                ['width' => 50, 'height' => 50, 'length' => 50, 'weight' => 100],
            ],
        ]);

        self::assertSame('ok', $result['status']);
        self::assertIsArray($result['box']);
        self::assertSame('small', $result['box']['id']);
        self::assertFalse($result['cacheHit']);
        self::assertSame('remote', $result['source']);
    }

    public function testSelectsContainerByVolumeUtilization(): void
    {
        $client = $this->createMock(BinPackingClientInterface::class);
        $cacheStore = $this->createMock(PackingCalculationCacheStoreInterface::class);

        $cacheStore
            ->expects(self::once())
            ->method('findResultByHash')
            ->willReturn(null);

        $cacheStore
            ->expects(self::once())
            ->method('saveResult');

        $client
            ->expects(self::once())
            ->method('pack')
            ->willReturn([
                'packedContainers' => [
                    [
                        'containerId' => 'small',
                        'items' => [
                            ['itemId' => 'item-1'],
                        ],
                        'volumeUtilization' => 0.4,
                    ],
                    [
                        'containerId' => 'large',
                        'items' => [
                            ['itemId' => 'item-1'],
                        ],
                        'volumeUtilization' => 0.9,
                    ],
                ],
                'unpackedItems' => [],
            ]);

        $service = new PackagingCalculationService(
            client: $client,
            cacheStore: $cacheStore,
            containers: [
                ['id' => 'small', 'width' => 100, 'height' => 100, 'length' => 100, 'maxWeight' => 1000],
                ['id' => 'large', 'width' => 200, 'height' => 200, 'length' => 200, 'maxWeight' => 1000],
            ],
        );

        $result = $service->calculateSmallestSingleBox([
            'products' => [
                ['width' => 50, 'height' => 50, 'length' => 50, 'weight' => 100],
            ],
        ]);

        self::assertSame('ok', $result['status']);
        self::assertIsArray($result['box']);
        self::assertSame('large', $result['box']['id']);
        self::assertFalse($result['cacheHit']);
        self::assertSame('remote', $result['source']);
    }

    public function testReturnsCacheHitWithoutCallingProvider(): void
    {
        $client = $this->createMock(BinPackingClientInterface::class);
        $cacheStore = $this->createMock(PackingCalculationCacheStoreInterface::class);

        $client->expects(self::never())->method('pack');
        $cacheStore
            ->expects(self::once())
            ->method('findResultByHash')
            ->willReturn([
                'status' => 'ok',
                'box' => ['id' => 'cached'],
                'cacheHit' => false,
                'source' => 'remote',
            ]);

        $cacheStore->expects(self::never())->method('saveResult');

        $service = new PackagingCalculationService(
            client: $client,
            cacheStore: $cacheStore,
            containers: [
                ['id' => 'small', 'width' => 100, 'height' => 100, 'length' => 100, 'maxWeight' => 1000],
            ],
        );

        $result = $service->calculateSmallestSingleBox([
            'products' => [
                ['width' => 50, 'height' => 50, 'length' => 50, 'weight' => 100],
            ],
        ]);

        self::assertSame('ok', $result['status']);
        self::assertIsArray($result['box']);
        self::assertSame('cached', $result['box']['id']);
        self::assertTrue($result['cacheHit']);
        self::assertSame('cache', $result['source']);
    }

    public function testCanonicalHashIgnoresProductOrder(): void
    {
        $client = $this->createMock(BinPackingClientInterface::class);
        $cacheStore = $this->createMock(PackingCalculationCacheStoreInterface::class);

        /** @var array<string, array<string, mixed>> $cachedByHash */
        $cachedByHash = [];
        $cacheStore
            ->method('findResultByHash')
            ->willReturnCallback(static function (string $requestHash) use (&$cachedByHash): ?array {
                if (!\array_key_exists($requestHash, $cachedByHash)) {
                    return null;
                }

                return $cachedByHash[$requestHash];
            });
        $cacheStore
            ->method('saveResult')
            ->willReturnCallback(static function (
                string $requestHash,
                array $groupedProducts,
                array $resultPayload,
            ) use (&$cachedByHash): void {
                $cachedByHash[$requestHash] = $resultPayload;
            });

        $client
            ->expects(self::once())
            ->method('pack')
            ->willReturn([
                'packedContainers' => [
                    [
                        'containerId' => 'small',
                        'items' => [
                            ['itemId' => 'item-1'],
                            ['itemId' => 'item-2'],
                        ],
                    ],
                ],
                'unpackedItems' => [],
            ]);

        $service = new PackagingCalculationService(
            client: $client,
            cacheStore: $cacheStore,
            containers: [
                ['id' => 'small', 'width' => 100, 'height' => 100, 'length' => 100, 'maxWeight' => 1000],
            ],
        );

        $first = $service->calculateSmallestSingleBox([
            'products' => [
                ['width' => 10, 'height' => 20, 'length' => 30, 'weight' => 100],
                ['width' => 5, 'height' => 5, 'length' => 5, 'weight' => 50],
            ],
        ]);

        $second = $service->calculateSmallestSingleBox([
            'products' => [
                ['width' => 5, 'height' => 5, 'length' => 5, 'weight' => 50],
                ['width' => 30, 'height' => 10, 'length' => 20, 'weight' => 100],
            ],
        ]);

        self::assertFalse($first['cacheHit']);
        self::assertSame('remote', $first['source']);
        self::assertTrue($second['cacheHit']);
        self::assertSame('cache', $second['source']);
    }

    public function testReturnsFallbackSourceWhenProviderMarksFallback(): void
    {
        $client = $this->createMock(BinPackingClientInterface::class);
        $cacheStore = $this->createMock(PackingCalculationCacheStoreInterface::class);

        $cacheStore
            ->expects(self::once())
            ->method('findResultByHash')
            ->willReturn(null);
        $cacheStore
            ->expects(self::once())
            ->method('saveResult');

        $client
            ->expects(self::once())
            ->method('pack')
            ->willReturn([
                'packedContainers' => [
                    [
                        'containerId' => 'small',
                        'items' => [['itemId' => 'item-1']],
                    ],
                ],
                'unpackedItems' => [],
                'source' => 'fallback',
            ]);

        $service = new PackagingCalculationService(
            client: $client,
            cacheStore: $cacheStore,
            containers: [
                ['id' => 'small', 'width' => 100, 'height' => 100, 'length' => 100, 'maxWeight' => 1000],
            ],
        );

        $result = $service->calculateSmallestSingleBox([
            'products' => [
                ['width' => 50, 'height' => 50, 'length' => 50, 'weight' => 100],
            ],
        ]);

        self::assertSame('ok', $result['status']);
        self::assertSame('fallback', $result['source']);
    }
}
