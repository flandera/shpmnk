<?php

declare(strict_types = 1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'packing_cache_item')]
class PackingCacheItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    /** @phpstan-ignore property.unusedType */
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: PackingCacheKey::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'cache_key_id', nullable: false, onDelete: 'CASCADE')]
    private PackingCacheKey $cacheKey;

    #[ORM\ManyToOne(targetEntity: PackingProductSignature::class)]
    #[ORM\JoinColumn(name: 'product_signature_id', nullable: false, onDelete: 'RESTRICT')]
    private PackingProductSignature $productSignature;

    #[ORM\Column(name: 'quantity')]
    private int $quantity;

    public function __construct(PackingProductSignature $productSignature, int $quantity)
    {
        $this->productSignature = $productSignature;
        $this->quantity = $quantity;
    }

    public function attachTo(PackingCacheKey $cacheKey): void
    {
        $this->cacheKey = $cacheKey;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCacheKey(): PackingCacheKey
    {
        return $this->cacheKey;
    }

    public function getProductSignature(): PackingProductSignature
    {
        return $this->productSignature;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }
}
