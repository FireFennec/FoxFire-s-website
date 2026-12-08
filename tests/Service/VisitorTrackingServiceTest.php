<?php

namespace App\Tests\Service;

use App\Repository\WebsiteVisitorRepository;
use App\Service\VisitorTrackingService;
use PHPUnit\Framework\TestCase;

class VisitorTrackingServiceTest extends TestCase
{
    private VisitorTrackingService $service;

    protected function setUp(): void
    {
        $repository = $this->createStub(
            WebsiteVisitorRepository::class
        );

        $this->service = new VisitorTrackingService(
            $repository,
            'test-secret'
        );
    }

    public function testSameVisitorGeneratesSameToken(): void
    {
        $firstToken = $this->service->generateVisitorToken(
            '192.0.2.1',
            'TestBrowser'
        );

        $secondToken = $this->service->generateVisitorToken(
            '192.0.2.1',
            'TestBrowser'
        );

        self::assertSame($firstToken, $secondToken);
    }

    public function testDifferentIpAddressesGenerateDifferentTokens(): void
    {
        $firstToken = $this->service->generateVisitorToken(
            '192.0.2.1',
            'TestBrowser'
        );

        $secondToken = $this->service->generateVisitorToken(
            '192.0.2.2',
            'TestBrowser'
        );

        self::assertNotSame($firstToken, $secondToken);
    }

    public function testDifferentUserAgentsGenerateDifferentTokens(): void
    {
        $firstToken = $this->service->generateVisitorToken(
            '192.0.2.1',
            'FirstBrowser'
        );

        $secondToken = $this->service->generateVisitorToken(
            '192.0.2.1',
            'SecondBrowser'
        );

        self::assertNotSame($firstToken, $secondToken);
    }

    public function testTokenHasValidSha256Format(): void
    {
        $token = $this->service->generateVisitorToken(
            '192.0.2.1',
            'TestBrowser'
        );

        self::assertSame(64, strlen($token));
        self::assertMatchesRegularExpression(
            '/^[a-f0-9]{64}$/',
            $token
        );
    }

    public function testTokenDoesNotContainOriginalVisitorData(): void
    {
        $ipAddress = '192.0.2.1';
        $userAgent = 'TestBrowser';

        $token = $this->service->generateVisitorToken(
            $ipAddress,
            $userAgent
        );

        self::assertStringNotContainsString($ipAddress, $token);
        self::assertStringNotContainsString($userAgent, $token);
    }

    public function testDifferentSecretsGenerateDifferentTokens(): void
    {
        $repository = $this->createStub(
            WebsiteVisitorRepository::class
        );

        $secondService = new VisitorTrackingService(
            $repository,
            'different-secret'
        );

        $firstToken = $this->service->generateVisitorToken(
            '192.0.2.1',
            'TestBrowser'
        );

        $secondToken = $secondService->generateVisitorToken(
            '192.0.2.1',
            'TestBrowser'
        );

        self::assertNotSame($firstToken, $secondToken);
    }

    public function testTrackVisitorDelegatesToRepository(): void
    {
        $repository = $this->createMock(
            WebsiteVisitorRepository::class
        );

        $token = str_repeat('a', 64);

        $repository
            ->expects(self::once())
            ->method('recordVisit')
            ->with($token);

        $service = new VisitorTrackingService(
            $repository,
            'test-secret'
        );

        $service->trackVisitor($token);
    }
}
