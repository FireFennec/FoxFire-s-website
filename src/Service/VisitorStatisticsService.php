<?php

namespace App\Service;

use App\Repository\WebsiteVisitorDailyStatisticRepository;

class VisitorStatisticsService
{
    public function __construct(
        private readonly WebsiteVisitorDailyStatisticRepository $visitorRepository,
    ) {
    }

    public function getStatistics(): array
    {
        $timezone = new \DateTimeZone('Europe/Prague');

        $today = new \DateTimeImmutable('today', $timezone);
        $tomorrow = $today->modify('+1 day');

        $last7Days = $today->modify('-6 days');
        $last30Days = $today->modify('-29 days');

        return [
            'today' => $this->visitorRepository->countVisitsBetween(
                $today,
                $tomorrow
            ),
            'last7Days' => $this->visitorRepository->countVisitsBetween(
                $last7Days,
                $tomorrow
            ),
            'last30Days' => $this->visitorRepository->countVisitsBetween(
                $last30Days,
                $tomorrow
            ),
            'allTime' => $this->visitorRepository->countAllVisits(),
        ];
    }

    public function getDailyStatistics(): array
    {
        $timezone = new \DateTimeZone('Europe/Prague');
        $today = new \DateTimeImmutable('today', $timezone);

        $statistics = [];

        for ($i = 6; $i >= 0; --$i) {
            $day = $today->modify(sprintf('-%d days', $i));
            $nextDay = $day->modify('+1 day');

            $statistics[] = [
                'date' => $day->format('d.m.Y'),
                'visits' => $this->visitorRepository->countVisitsBetween(
                    $day,
                    $nextDay
                ),
            ];
        }

        return $statistics;
    }
}
