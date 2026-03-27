<?php

declare(strict_types = 1);

namespace App\Repository;

use App\Entity\PackingCacheKey;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PackingCacheKey>
 */
class PackingCacheKeyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PackingCacheKey::class);
    }

    public function findOneByRequestHash(string $requestHash): ?PackingCacheKey
    {
        return $this->findOneBy(['requestHash' => $requestHash]);
    }

    public function save(PackingCacheKey $cacheKey): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->persist($cacheKey);
        $entityManager->flush();
    }

    public function deleteExpired(int $coldDays, int $hotDays, int $hotThreshold): int
    {
        $entityManager = $this->getEntityManager();
        $connection = $entityManager->getConnection();
        $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $coldCutoff = $nowUtc->sub(new DateInterval(\sprintf('P%dD', $coldDays)))->format('Y-m-d H:i:s');
        $hotCutoff = $nowUtc->sub(new DateInterval(\sprintf('P%dD', $hotDays)))->format('Y-m-d H:i:s');

        $sql = <<<'SQL'
            DELETE FROM packing_cache_key
            WHERE
                (
                    hit_count < :hotThreshold
                    AND last_hit_at < :coldCutoff
                )
                OR
                (
                    hit_count >= :hotThreshold
                    AND last_hit_at < :hotCutoff
                )
            SQL;

        $deleted = $connection->executeStatement($sql, [
            'hotThreshold' => $hotThreshold,
            'coldCutoff' => $coldCutoff,
            'hotCutoff' => $hotCutoff,
        ]);

        return (int) $deleted;
    }
}
