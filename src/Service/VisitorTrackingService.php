<?php

namespace App\Service;

use App\Repository\WebsiteVisitorRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class VisitorTrackingService
{
    public function __construct(
        private readonly WebsiteVisitorRepository $visitorRepository,
        #[Autowire('%kernel.secret%')]
        private readonly string $secret,
    ) {
    }

    public function trackVisitor(string $visitorToken): void
    {
        $this->visitorRepository->recordVisit($visitorToken);
    }

    public function generateVisitorToken(
        string $ipAddress,
        string $userAgent,
    ): string {
        $date = new \DateTimeImmutable(
            'now',
            new \DateTimeZone('Europe/Prague')
        );

        $data = json_encode([
            $date->format('Y-m-d'),
            $ipAddress,
            $userAgent,
        ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);

        return hash_hmac('sha256', $data, $this->secret);
    }
}
