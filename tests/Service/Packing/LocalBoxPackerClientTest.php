<?php

declare(strict_types = 1);

namespace App\Tests\Service\Packing;

use App\Service\Packing\LocalBoxPackerClient;
use PHPUnit\Framework\TestCase;

final class LocalBoxPackerClientTest extends TestCase
{
    public function testPacksAllItemsIntoSingleContainerWhenTheyFit(): void
    {
        $client = new LocalBoxPackerClient();

        $result = $client->pack(
            containers: [
                ['id' => 'small', 'width' => 100, 'length' => 100, 'depth' => 100, 'maxWeight' => 2000],
            ],
            items: [
                ['id' => 'item-1', 'width' => 30, 'length' => 30, 'depth' => 30, 'weight' => 200],
                ['id' => 'item-2', 'width' => 20, 'length' => 20, 'depth' => 20, 'weight' => 100],
            ],
        );
        /** @var array<int, array<string, mixed>> $packedContainers */
        $packedContainers = $result['packedContainers'];
        /** @var array<int, array<string, mixed>> $unpackedItems */
        $unpackedItems = $result['unpackedItems'];

        self::assertSame([], $unpackedItems);
        self::assertCount(1, $packedContainers);
        self::assertSame('small', $packedContainers[0]['containerId']);
        /** @var array<int, array<string, mixed>> $packedItems */
        $packedItems = $packedContainers[0]['items'];
        self::assertCount(2, $packedItems);
    }

    public function testReturnsUnpackedItemWhenContainerIsTooSmall(): void
    {
        $client = new LocalBoxPackerClient();

        $result = $client->pack(
            containers: [
                ['id' => 'small', 'width' => 20, 'length' => 20, 'depth' => 20, 'maxWeight' => 1000],
            ],
            items: [
                ['id' => 'item-1', 'width' => 30, 'length' => 30, 'depth' => 30, 'weight' => 200],
            ],
        );
        /** @var array<int, array<string, mixed>> $packedContainers */
        $packedContainers = $result['packedContainers'];
        /** @var array<int, array<string, mixed>> $unpackedItems */
        $unpackedItems = $result['unpackedItems'];

        self::assertSame([], $packedContainers);
        self::assertCount(1, $unpackedItems);
        self::assertSame('item-1', $unpackedItems[0]['itemId']);
    }
}
