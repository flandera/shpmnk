<?php

declare(strict_types = 1);

namespace App\Service\Packing;

use DVDoug\BoxPacker\Packer;

final class LocalBoxPackerClient implements BinPackingClientInterface
{
    /**
     * @param array<string, int|string> $container
     * @param array<int, array<string, int|string|bool>> $items
     *
     * @return array<string, mixed>
     */
    public function pack(array $container, array $items): array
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
