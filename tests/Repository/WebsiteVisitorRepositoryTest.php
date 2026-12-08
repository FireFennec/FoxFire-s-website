<?php

namespace App\Tests\Repository;

use App\Repository\WebsiteVisitorRepository;
use App\Repository\WebsiteVisitorDailyStatisticRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class WebsiteVisitorRepositoryTest extends KernelTestCase
{
    private WebsiteVisitorRepository $repository;
    private WebsiteVisitorDailyStatisticRepository $statisticsRepository;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->repository = self::getContainer()
            ->get(WebsiteVisitorRepository::class);

        $this->statisticsRepository = self::getContainer()
            ->get(WebsiteVisitorDailyStatisticRepository::class);

        $this->entityManager = self::getContainer()
            ->get(EntityManagerInterface::class);

        $connection = $this->entityManager->getConnection();

        $connection->executeStatement(
            'DELETE FROM website_visitor'
        );

        $connection->executeStatement(
            'DELETE FROM website_visitor_daily_statistic'
        );
    }

    public function testRecordVisitCreatesVisitor(): void
    {
        $this->repository->recordVisit(str_repeat('a', 64));

        self::assertSame(1, $this->repository->count([]));
        self::assertSame(1, $this->statisticsRepository->countAllVisits());
    }

    public function testRepeatedVisitDoesNotCreateDuplicate(): void
    {
        $token = str_repeat('a', 64);

        $this->repository->recordVisit($token);
        $this->repository->recordVisit($token);
        $this->repository->recordVisit($token);

        self::assertSame(1, $this->repository->count([]));
        self::assertSame(1, $this->statisticsRepository->countAllVisits());
    }

    public function testDifferentTokensCreateSeparateVisitors(): void
    {
        $this->repository->recordVisit(str_repeat('a', 64));
        $this->repository->recordVisit(str_repeat('b', 64));

        self::assertSame(2, $this->repository->count([]));
        self::assertSame(2, $this->statisticsRepository->countAllVisits());
    }

    public function testRecentVisitDoesNotUpdateLastVisit(): void
    {
        $token = str_repeat('a', 64);

        $this->insertVisitor(
            $token,
            '-2 minutes',
            '-2 minutes'
        );

        $before = $this->getVisitorData($token);

        $this->repository->recordVisit($token);

        $after = $this->getVisitorData($token);

        self::assertSame(
            $before['last_visit_at'],
            $after['last_visit_at']
        );
    }

    public function testOlderVisitUpdatesLastVisit(): void
    {
        $token = str_repeat('a', 64);

        $this->insertVisitor(
            $token,
            '-10 minutes',
            '-10 minutes'
        );

        $before = $this->getVisitorData($token);

        $this->repository->recordVisit($token);

        $after = $this->getVisitorData($token);

        self::assertGreaterThan(
            $before['last_visit_at'],
            $after['last_visit_at']
        );

        self::assertSame(
            $before['first_visit_at'],
            $after['first_visit_at']
        );

        self::assertSame(1, $this->repository->count([]));
    }

    public function testCountVisitsBetweenReturnsCorrectCount(): void
    {
        $this->insertDailyStatistic('2026-01-10', 3);
        $this->insertDailyStatistic('2026-01-11', 5);
        $this->insertDailyStatistic('2026-01-15', 7);

        $timezone = new \DateTimeZone('Europe/Prague');

        $count = $this->statisticsRepository->countVisitsBetween(
            new \DateTimeImmutable('2026-01-10', $timezone),
            new \DateTimeImmutable('2026-01-12', $timezone)
        );

        self::assertSame(8, $count);
        self::assertSame(15, $this->statisticsRepository->countAllVisits());
    }

    public function testCountVisitsBetweenIncludesStartAndExcludesEnd(): void
    {
        $this->insertDailyStatistic('2026-01-10', 4);
        $this->insertDailyStatistic('2026-01-11', 6);

        $timezone = new \DateTimeZone('Europe/Prague');

        $count = $this->statisticsRepository->countVisitsBetween(
            new \DateTimeImmutable('2026-01-10', $timezone),
            new \DateTimeImmutable('2026-01-11', $timezone)
        );

        self::assertSame(4, $count);
    }

    public function testEmptyRepositoryReturnsZeroVisits(): void
    {
        self::assertSame(0, $this->repository->count([]));
        self::assertSame(0, $this->statisticsRepository->countAllVisits());
    }

    public function testDeleteExpiredVisitorsPreservesStatistics(): void
    {
        $expiredToken = str_repeat('a', 64);
        $recentToken = str_repeat('b', 64);

        $this->insertVisitor(
            $expiredToken,
            '-31 days',
            '-31 days'
        );

        $this->insertVisitor(
            $recentToken,
            '-29 days',
            '-29 days'
        );

        $timezone = new \DateTimeZone('Europe/Prague');

        $this->insertDailyStatistic(
            (new \DateTimeImmutable('-31 days', $timezone))
                ->format('Y-m-d'),
            1
        );

        $this->insertDailyStatistic(
            (new \DateTimeImmutable('-29 days', $timezone))
                ->format('Y-m-d'),
            1
        );

        $deletedVisitors = $this->repository->deleteExpiredVisitors();

        self::assertSame(1, $deletedVisitors);
        self::assertSame(1, $this->repository->count([]));

        self::assertNull(
            $this->repository->findOneBy([
                'visitorToken' => $expiredToken,
            ])
        );

        self::assertNotNull(
            $this->repository->findOneBy([
                'visitorToken' => $recentToken,
            ])
        );

        self::assertSame(
            2,
            $this->statisticsRepository->countAllVisits()
        );
    }

    private function insertVisitor(
        string $token,
        string $firstVisit,
        string $lastVisit,
    ): void {
        $timezone = new \DateTimeZone('UTC');

        $this->entityManager->getConnection()->insert(
            'website_visitor',
            [
                'visitor_token' => $token,
                'first_visit_at' => (
                new \DateTimeImmutable($firstVisit, $timezone)
                )->format('Y-m-d H:i:s'),
                'last_visit_at' => (
                new \DateTimeImmutable($lastVisit, $timezone)
                )->format('Y-m-d H:i:s'),
            ]
        );
    }

    private function insertDailyStatistic(
        string $date,
        int $visits
    ): void {
        $this->entityManager->getConnection()->insert(
            'website_visitor_daily_statistic',
            [
                'date' => $date,
                'visits' => $visits,
            ]
        );
    }

    private function getVisitorData(string $token): array
    {
        $visitor = $this->entityManager->getConnection()
            ->fetchAssociative(
                'SELECT * FROM website_visitor WHERE visitor_token = :token',
                ['token' => $token]
            );

        self::assertIsArray($visitor);

        return $visitor;
    }
}
