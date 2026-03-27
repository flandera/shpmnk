<?php

declare(strict_types = 1);

namespace App\Repository;

use App\Entity\PackingProductSignature;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PackingProductSignature>
 */
class PackingProductSignatureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PackingProductSignature::class);
    }

    public function findOneBySignatureHash(string $signatureHash): ?PackingProductSignature
    {
        return $this->findOneBy(['signatureHash' => $signatureHash]);
    }

    public function save(PackingProductSignature $signature): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->persist($signature);
        $entityManager->flush();
    }
}
