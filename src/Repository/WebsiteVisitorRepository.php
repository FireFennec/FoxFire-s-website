<?php

namespace App\Repository;

use App\Entity\WebsiteVisitor;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WebsiteVisitor>
 */
class WebsiteVisitorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WebsiteVisitor::class);
    }

    public function findByVisitorToken(string $visitorToken): ?WebsiteVisitor
    {
        return $this->findOneBy([
            'visitorToken' => $visitorToken,
        ]);
    }

    public function recordVisit(string $visitorToken): void
    {
        $now = new \DateTimeImmutable(
            'now',
            new \DateTimeZone('UTC')
        );

        $date = $now->setTimezone(
            new \DateTimeZone('Europe/Prague')
        )->format('Y-m-d');

        $this->getEntityManager()
            ->getConnection()
            ->executeStatement(
                "
            WITH new_visitor AS (
                INSERT INTO website_visitor (
                    visitor_token,
                    first_visit_at,
                    last_visit_at
                )
                VALUES (:token, :now, :now)
                ON CONFLICT (visitor_token) DO NOTHING
                RETURNING id
            ),
            updated_visitor AS (
                UPDATE website_visitor
                SET last_visit_at = :now
                WHERE visitor_token = :token
                    AND last_visit_at <=
                        CAST(:now AS TIMESTAMP) - INTERVAL '5 minutes'
                RETURNING id
            )
            INSERT INTO website_visitor_daily_statistic (
                date,
                visits
            )
            SELECT CAST(:date AS DATE), 1
            FROM new_visitor
            ON CONFLICT (date)
            DO UPDATE SET visits =
                website_visitor_daily_statistic.visits + 1
            ",
                [
                    'token' => $visitorToken,
                    'now' => $now->format('Y-m-d H:i:s'),
                    'date' => $date,
                ]
            );
    }

    public function deleteExpiredVisitors(): int
    {
        $cutoff = new \DateTimeImmutable(
            '-30 days',
            new \DateTimeZone('UTC')
        );

        return (int) $this->createQueryBuilder('v')
            ->delete()
            ->where('v.lastVisitAt < :cutoff')
            ->setParameter('cutoff', $cutoff)
            ->getQuery()
            ->execute();
    }
}
