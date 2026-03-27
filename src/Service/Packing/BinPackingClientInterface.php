<?php

declare(strict_types = 1);

namespace App\Service\Packing;

interface BinPackingClientInterface
{
    /**
     * @param array<string, int|string> $container
     * @param array<int, array<string, int|string|bool>> $items
     *
     * @return array<string, mixed>
     */
    public function pack(array $container, array $items): array;
}
