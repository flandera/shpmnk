<?php

declare(strict_types = 1);

namespace App\Entity;

use App\Repository\PackingProductSignatureRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PackingProductSignatureRepository::class)]
#[ORM\Table(name: 'packing_product_signature')]
#[ORM\UniqueConstraint(name: 'uniq_packing_product_signature_hash', columns: ['signature_hash'])]
class PackingProductSignature
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    /** @phpstan-ignore property.unusedType */
    private ?int $id = null;

    #[ORM\Column(length: 64, name: 'signature_hash')]
    private string $signatureHash;

    #[ORM\Column(name: 'width')]
    private int $width;

    #[ORM\Column(name: 'height')]
    private int $height;

    #[ORM\Column(name: 'length')]
    private int $length;

    #[ORM\Column(name: 'weight')]
    private int $weight;

    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    private DateTimeImmutable $createdAt;

    public function __construct(string $signatureHash, int $width, int $height, int $length, int $weight)
    {
        $this->signatureHash = $signatureHash;
        $this->width = $width;
        $this->height = $height;
        $this->length = $length;
        $this->weight = $weight;
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSignatureHash(): string
    {
        return $this->signatureHash;
    }

    public function getWidth(): int
    {
        return $this->width;
    }

    public function getHeight(): int
    {
        return $this->height;
    }

    public function getLength(): int
    {
        return $this->length;
    }

    public function getWeight(): int
    {
        return $this->weight;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
