<?php

declare(strict_types = 1);

namespace App\Entity;

use App\Repository\PackingCacheKeyRepository;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PackingCacheKeyRepository::class)]
#[ORM\Table(name: 'packing_cache_key')]
#[ORM\UniqueConstraint(name: 'uniq_packing_cache_key_request_hash', columns: ['request_hash'])]
class PackingCacheKey
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    /** @phpstan-ignore property.unusedType */
    private ?int $id = null;

    #[ORM\Column(length: 64, name: 'request_hash')]
    private string $requestHash;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json', name: 'result_payload')]
    private array $resultPayload = [];

    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', name: 'updated_at')]
    private DateTimeImmutable $updatedAt;

    #[ORM\Column(type: 'datetime_immutable', name: 'last_hit_at')]
    private DateTimeImmutable $lastHitAt;

    #[ORM\Column(name: 'hit_count')]
    private int $hitCount = 0;

    /** @var Collection<int, PackingCacheItem> */
    #[ORM\OneToMany(
        mappedBy: 'cacheKey',
        targetEntity: PackingCacheItem::class,
        cascade: ['persist'],
        orphanRemoval: true
    )]
    private Collection $items;

    /**
     * @param array<string, mixed> $resultPayload
     */
    public function __construct(string $requestHash, array $resultPayload)
    {
        $now = new DateTimeImmutable();
        $this->requestHash = $requestHash;
        $this->resultPayload = $resultPayload;
        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->lastHitAt = $now;
        $this->items = new ArrayCollection();
    }

    /**
     * @param array<string, mixed> $resultPayload
     */
    public function refreshResult(array $resultPayload): void
    {
        $this->resultPayload = $resultPayload;
        $this->updatedAt = new DateTimeImmutable();
    }

    public function replaceItems(PackingCacheItem ...$items): void
    {
        foreach ($this->items as $existingItem) {
            $this->items->removeElement($existingItem);
        }

        foreach ($items as $item) {
            $item->attachTo($this);
            $this->items->add($item);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getResultPayload(): array
    {
        return $this->resultPayload;
    }

    public function registerHit(): void
    {
        ++$this->hitCount;
        $this->lastHitAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRequestHash(): string
    {
        return $this->requestHash;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getLastHitAt(): DateTimeImmutable
    {
        return $this->lastHitAt;
    }

    public function getHitCount(): int
    {
        return $this->hitCount;
    }
}
