<?php

namespace App\Repository;

use App\Entity\WebsiteVisitorDailyStatistic;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WebsiteVisitorDailyStatistic>
 */
class WebsiteVisitorDailyStatisticRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct(
            $registry,
            WebsiteVisitorDailyStatistic::class
        );
    }

    public function countAllVisits(): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COALESCE(SUM(s.visits), 0)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countVisitsBetween(
        \DateTimeImmutable $from,
        \DateTimeImmutable $to
    ): int {
        return (int) $this->createQueryBuilder('s')
            ->select('COALESCE(SUM(s.visits), 0)')
            ->where('s.date >= :from')
            ->andWhere('s.date < :to')
            ->setParameter('from', $from, Types::DATE_IMMUTABLE)
            ->setParameter('to', $to, Types::DATE_IMMUTABLE)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
