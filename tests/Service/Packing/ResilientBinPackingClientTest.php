<?php

declare(strict_types = 1);

namespace App\Tests\Service\Packing;

use App\Service\Packing\BinPackingClientInterface;
use App\Service\Packing\ResilientBinPackingClient;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

final class ResilientBinPackingClientTest extends TestCase
{
    public function testUsesPrimaryClientWhenAvailable(): void
    {
        $primary = $this->createMock(BinPackingClientInterface::class);
        $fallback = $this->createMock(BinPackingClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $container = ['id' => 'small', 'width' => 100, 'length' => 100, 'depth' => 100, 'maxWeight' => 1000];
        $items = [['id' => 'item-1', 'width' => 10, 'length' => 10, 'depth' => 10, 'weight' => 100]];
        $containers = [$container];
        $expected = [
            'packedContainers' => [['containerId' => 'small', 'items' => [['itemId' => 'item-1']]]],
            'unpackedItems' => [],
        ];

        $primary
            ->expects(self::once())
            ->method('pack')
            ->with($containers, $items)
            ->willReturn($expected);

        $fallback->expects(self::never())->method('pack');
        $logger->expects(self::never())->method('warning');

        $client = new ResilientBinPackingClient($primary, $fallback, $logger);
        $result = $client->pack($containers, $items);

        self::assertSame($expected['packedContainers'], $result['packedContainers']);
        self::assertSame($expected['unpackedItems'], $result['unpackedItems']);
        self::assertSame('remote', $result['source']);
    }

    public function testFallsBackWhenPrimaryThrows(): void
    {
        $primary = $this->createMock(BinPackingClientInterface::class);
        $fallback = $this->createMock(BinPackingClientInterface::class);
        $logger = $this->createMock(LoggerInterface::class);

        $container = ['id' => 'small', 'width' => 100, 'length' => 100, 'depth' => 100, 'maxWeight' => 1000];
        $items = [['id' => 'item-1', 'width' => 10, 'length' => 10, 'depth' => 10, 'weight' => 100]];
        $containers = [$container];
        $fallbackResult = [
            'packedContainers' => [['containerId' => 'small', 'items' => [['itemId' => 'item-1']]]],
            'unpackedItems' => [],
        ];

        $primary
            ->expects(self::once())
            ->method('pack')
            ->with($containers, $items)
            ->willThrowException(new RuntimeException('Remote API unavailable'));

        $fallback
            ->expects(self::once())
            ->method('pack')
            ->with($containers, $items)
            ->willReturn($fallbackResult);

        $logger->expects(self::once())->method('warning');

        $client = new ResilientBinPackingClient($primary, $fallback, $logger);

        $result = $client->pack($containers, $items);

        self::assertSame($fallbackResult['packedContainers'], $result['packedContainers']);
        self::assertSame($fallbackResult['unpackedItems'], $result['unpackedItems']);
        self::assertSame('fallback', $result['source']);
    }
}
