<?php

declare(strict_types = 1);

namespace App\Service\Packing;

interface BinPackingClientInterface
{
    /**
     * Packs the given items into the given containers and returns the provider's
     * packed/unpacked breakdown.
     *
     * @param array<int, array<string, int|string>> $containers
     * @param array<int, array<string, int|string|bool>> $items
     *
     * @return array<string, mixed>
     */
    public function pack(array $containers, array $items): array;
}
