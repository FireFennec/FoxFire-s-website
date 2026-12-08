<?php

namespace App\Tests\Service;

use App\Repository\WebsiteVisitorDailyStatisticRepository;
use App\Service\VisitorStatisticsService;
use PHPUnit\Framework\TestCase;

class VisitorStatisticsServiceTest extends TestCase
{
    public function testGetStatisticsReturnsCorrectValues(): void
    {
        $repository = $this->createMock(
            WebsiteVisitorDailyStatisticRepository::class
        );

        $repository->expects(self::exactly(3))
            ->method('countVisitsBetween')
            ->willReturnOnConsecutiveCalls(5, 25, 100);

        $repository->expects(self::once())
            ->method('countAllVisits')
            ->willReturn(250);

        $service = new VisitorStatisticsService($repository);

        self::assertSame([
            'today' => 5,
            'last7Days' => 25,
            'last30Days' => 100,
            'allTime' => 250,
        ], $service->getStatistics());
    }

    public function testEmptyStatisticsReturnZeroValues(): void
    {
        $repository = $this->createStub(
            WebsiteVisitorDailyStatisticRepository::class
        );

        $repository->method('countVisitsBetween')
            ->willReturn(0);

        $repository->method('countAllVisits')
            ->willReturn(0);

        $service = new VisitorStatisticsService($repository);

        self::assertSame([
            'today' => 0,
            'last7Days' => 0,
            'last30Days' => 0,
            'allTime' => 0,
        ], $service->getStatistics());
    }

    public function testStatisticsUseCorrectDateRanges(): void
    {
        $repository = $this->createMock(
            WebsiteVisitorDailyStatisticRepository::class
        );

        $timezone = new \DateTimeZone('Europe/Prague');

        $today = new \DateTimeImmutable('today', $timezone);
        $tomorrow = $today->modify('+1 day');

        $expectedRanges = [
            [
                $today,
                $tomorrow,
            ],
            [
                $today->modify('-6 days'),
                $tomorrow,
            ],
            [
                $today->modify('-29 days'),
                $tomorrow,
            ],
        ];

        $actualRanges = [];

        $repository->expects(self::exactly(3))
            ->method('countVisitsBetween')
            ->willReturnCallback(
                function (
                    \DateTimeImmutable $from,
                    \DateTimeImmutable $to,
                ) use (&$actualRanges): int {
                    $actualRanges[] = [$from, $to];

                    return 0;
                }
            );

        $repository->method('countAllVisits')
            ->willReturn(0);

        $service = new VisitorStatisticsService($repository);
        $service->getStatistics();

        self::assertEquals($expectedRanges, $actualRanges);
    }

    public function testDailyStatisticsContainSevenDays(): void
    {
        $repository = $this->createMock(
            WebsiteVisitorDailyStatisticRepository::class
        );

        $repository->expects(self::exactly(7))
            ->method('countVisitsBetween')
            ->willReturn(0);

        $service = new VisitorStatisticsService($repository);

        self::assertCount(7, $service->getDailyStatistics());
    }

    public function testDailyStatisticsContainCorrectDatesAndValues(): void
    {
        $repository = $this->createStub(
            WebsiteVisitorDailyStatisticRepository::class
        );

        $repository->method('countVisitsBetween')
            ->willReturnOnConsecutiveCalls(1, 2, 0, 4, 5, 0, 7);

        $service = new VisitorStatisticsService($repository);

        $statistics = $service->getDailyStatistics();

        $today = new \DateTimeImmutable(
            'today',
            new \DateTimeZone('Europe/Prague')
        );

        $expectedVisits = [1, 2, 0, 4, 5, 0, 7];

        foreach ($statistics as $index => $day) {
            $expectedDate = $today->modify(
                sprintf('-%d days', 6 - $index)
            );

            self::assertSame(
                $expectedDate->format('d.m.Y'),
                $day['date']
            );

            self::assertSame(
                $expectedVisits[$index],
                $day['visits']
            );
        }
    }

    public function testDailyStatisticsUseCorrectDateRanges(): void
    {
        $repository = $this->createMock(
            WebsiteVisitorDailyStatisticRepository::class
        );

        $actualRanges = [];

        $repository->expects(self::exactly(7))
            ->method('countVisitsBetween')
            ->willReturnCallback(
                function (
                    \DateTimeImmutable $from,
                    \DateTimeImmutable $to,
                ) use (&$actualRanges): int {
                    $actualRanges[] = [$from, $to];

                    return 0;
                }
            );

        $service = new VisitorStatisticsService($repository);
        $service->getDailyStatistics();

        $today = new \DateTimeImmutable(
            'today',
            new \DateTimeZone('Europe/Prague')
        );

        foreach ($actualRanges as $index => [$from, $to]) {
            $day = $today->modify(
                sprintf('-%d days', 6 - $index)
            );

            self::assertEquals(
                $day,
                $from
            );

            self::assertEquals(
                $day->modify('+1 day'),
                $to
            );

            self::assertSame(
                'Europe/Prague',
                $from->getTimezone()->getName()
            );

            self::assertSame(
                'Europe/Prague',
                $to->getTimezone()->getName()
            );
        }
    }
}
