<?php

declare(strict_types = 1);

namespace App\Service\Packing;

use DVDoug\BoxPacker\Packer;

final class LocalBoxPackerClient implements BinPackingClientInterface
{
    /**
     * @param array<int, array<string, int|string>> $containers
     * @param array<int, array<string, int|string|bool>> $items
     *
     * @return array<string, mixed>
     */
    public function pack(array $containers, array $items): array
    {
        $packedContainers = [];
        /** @var array<string, array<string, mixed>> $unpackedItemsById */
        $unpackedItemsById = [];

        foreach ($containers as $container) {
            $result = $this->packSingleContainer($container, $items);
            $packedContainersFromResult = $result['packedContainers'] ?? [];
            if (\is_array($packedContainersFromResult)) {
                foreach ($packedContainersFromResult as $packedContainer) {
                    $packedContainers[] = $packedContainer;
                }
            }

            $unpackedItemsFromResult = $result['unpackedItems'] ?? [];
            if (\is_array($unpackedItemsFromResult)) {
                foreach ($unpackedItemsFromResult as $unpackedItem) {
                    if (!\is_array($unpackedItem)) {
                        continue;
                    }

                    $itemId = $unpackedItem['itemId'] ?? null;
                    if (!\is_string($itemId) || $itemId === '') {
                        continue;
                    }

                    $unpackedItemsById[$itemId] = $unpackedItem;
                }
            }
        }

        return [
            'packedContainers' => $packedContainers,
            'unpackedItems' => \array_values($unpackedItemsById),
        ];
    }

    /**
     * @param array<string, int|string> $container
     * @param array<int, array<string, int|string|bool>> $items
     *
     * @return array<string, mixed>
     */
    private function packSingleContainer(array $container, array $items): array
    {
        $box = new BoxPackerBox(
            reference: (string) ($container['id'] ?? 'container'),
            width: (int) $container['width'],
            length: (int) $container['length'],
            depth: (int) $container['depth'],
            maxWeight: (int) $container['maxWeight'],
        );

        $packer = new Packer();
        $packer->throwOnUnpackableItem(false);
        $packer->addBox($box);

        foreach ($items as $item) {
            $packer->addItem(new BoxPackerItem(
                description: (string) ($item['id'] ?? 'item'),
                width: (int) $item['width'],
                length: (int) $item['length'],
                depth: (int) $item['depth'],
                weight: (int) $item['weight'],
            ));
        }

        $packedBoxes = $packer->pack();
        $packedContainers = [];
        foreach ($packedBoxes as $packedBox) {
            $packedItems = [];
            foreach ($packedBox->items as $packedItem) {
                $packedItems[] = ['itemId' => $packedItem->item->getDescription()];
            }

            $packedContainers[] = [
                'containerId' => $packedBox->box->getReference(),
                'items' => $packedItems,
            ];
        }

        $unpackedItems = [];
        foreach ($packer->getUnpackedItems() as $unpackedItem) {
            $unpackedItems[] = ['itemId' => $unpackedItem->getDescription()];
        }

        return [
            'packedContainers' => $packedContainers,
            'unpackedItems' => $unpackedItems,
        ];
    }
}
