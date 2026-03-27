<?php

declare(strict_types = 1);

namespace App\Service\Packing;

use DVDoug\BoxPacker\Box;

final readonly class BoxPackerBox implements Box
{
    public function __construct(
        private string $reference,
        private int $width,
        private int $length,
        private int $depth,
        private int $maxWeight,
    ) {
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getOuterWidth(): int
    {
        return $this->width;
    }

    public function getOuterLength(): int
    {
        return $this->length;
    }

    public function getOuterDepth(): int
    {
        return $this->depth;
    }

    public function getEmptyWeight(): int
    {
        return 0;
    }

    public function getInnerWidth(): int
    {
        return $this->width;
    }

    public function getInnerLength(): int
    {
        return $this->length;
    }

    public function getInnerDepth(): int
    {
        return $this->depth;
    }

    public function getMaxWeight(): int
    {
        return $this->maxWeight;
    }
}
