<?php

namespace App\Tests\EventSubscriber;

use App\EventSubscriber\VisitorTrackingSubscriber;
use App\Service\VisitorTrackingService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

class VisitorTrackingSubscriberTest extends TestCase
{
    public function testSubscriberRegistersResponseEvent(): void
    {
        self::assertSame(
            ['onKernelResponse', -5],
            VisitorTrackingSubscriber::getSubscribedEvents()[KernelEvents::RESPONSE]
        );
    }

    public function testValidRequestTracksVisitor(): void
    {
        $service = $this->createMock(VisitorTrackingService::class);
        $security = $this->createStub(Security::class);
        $logger = $this->createStub(LoggerInterface::class);

        $security->method('isGranted')->willReturn(false);

        $token = str_repeat('a', 64);

        $service->expects(self::once())
            ->method('generateVisitorToken')
            ->with('192.0.2.1', 'TestBrowser')
            ->willReturn($token);

        $service->expects(self::once())
            ->method('trackVisitor')
            ->with($token);

        $subscriber = new VisitorTrackingSubscriber(
            $service,
            $security,
            $logger
        );

        $subscriber->onKernelResponse(
            $this->createResponseEvent()
        );
    }

    #[DataProvider('ignoredRequestProvider')]
    public function testInvalidRequestIsIgnored(
        string $path,
        string $method,
        int $statusCode,
        string $contentType,
        bool $isSuperAdmin,
        bool $isAjax,
        int $requestType,
        ?string $ipAddress,
        ?string $userAgent,
    ): void {
        $service = $this->createMock(VisitorTrackingService::class);
        $security = $this->createStub(Security::class);
        $logger = $this->createStub(LoggerInterface::class);

        $security->method('isGranted')
            ->willReturn($isSuperAdmin);

        $service->expects(self::never())
            ->method('generateVisitorToken');

        $service->expects(self::never())
            ->method('trackVisitor');

        $subscriber = new VisitorTrackingSubscriber(
            $service,
            $security,
            $logger
        );

        $subscriber->onKernelResponse(
            $this->createResponseEvent(
                $path,
                $method,
                $statusCode,
                $contentType,
                $isAjax,
                $requestType,
                $ipAddress,
                $userAgent
            )
        );
    }

    public static function ignoredRequestProvider(): iterable
    {
        $defaults = [
            'path' => '/',
            'method' => 'GET',
            'statusCode' => 200,
            'contentType' => 'text/html',
            'isSuperAdmin' => false,
            'isAjax' => false,
            'requestType' => HttpKernelInterface::MAIN_REQUEST,
            'ipAddress' => '192.0.2.1',
            'userAgent' => 'TestBrowser',
        ];

        yield 'POST request' => array_replace(
            $defaults,
            ['method' => 'POST']
        );

        yield 'HEAD request' => array_replace(
            $defaults,
            ['method' => 'HEAD']
        );

        yield 'redirect response' => array_replace(
            $defaults,
            ['statusCode' => 302]
        );

        yield 'client error' => array_replace(
            $defaults,
            ['statusCode' => 404]
        );

        yield 'server error' => array_replace(
            $defaults,
            ['statusCode' => 500]
        );

        yield 'JSON response' => array_replace(
            $defaults,
            ['contentType' => 'application/json']
        );

        yield 'super admin' => array_replace(
            $defaults,
            ['isSuperAdmin' => true]
        );

        yield 'AJAX request' => array_replace(
            $defaults,
            ['isAjax' => true]
        );

        yield 'admin route' => array_replace(
            $defaults,
            ['path' => '/admin/activity']
        );

        yield 'API route' => array_replace(
            $defaults,
            ['path' => '/api/test']
        );

        yield 'profiler route' => array_replace(
            $defaults,
            ['path' => '/_profiler']
        );

        yield 'subrequest' => array_replace(
            $defaults,
            ['requestType' => HttpKernelInterface::SUB_REQUEST]
        );

        yield 'missing IP address' => array_replace(
            $defaults,
            ['ipAddress' => null]
        );

        yield 'missing user agent' => array_replace(
            $defaults,
            ['userAgent' => null]
        );

        yield 'empty user agent' => array_replace(
            $defaults,
            ['userAgent' => '']
        );
    }

    public function testTrackingFailureIsLogged(): void
    {
        $service = $this->createMock(VisitorTrackingService::class);
        $security = $this->createStub(Security::class);
        $logger = $this->createMock(LoggerInterface::class);

        $security->method('isGranted')->willReturn(false);

        $service->method('generateVisitorToken')
            ->willReturn(str_repeat('a', 64));

        $service->expects(self::once())
            ->method('trackVisitor')
            ->willThrowException(
                new \RuntimeException('Tracking failed')
            );

        $logger->expects(self::once())
            ->method('warning')
            ->with(
                'Visitor tracking failed.',
                ['exception_type' => \RuntimeException::class]
            );

        $subscriber = new VisitorTrackingSubscriber(
            $service,
            $security,
            $logger
        );

        $event = $this->createResponseEvent();

        $subscriber->onKernelResponse($event);

        self::assertSame(
            200,
            $event->getResponse()->getStatusCode()
        );
    }

    private function createResponseEvent(
        string $path = '/',
        string $method = 'GET',
        int $statusCode = 200,
        string $contentType = 'text/html',
        bool $isAjax = false,
        int $requestType = HttpKernelInterface::MAIN_REQUEST,
        ?string $ipAddress = '192.0.2.1',
        ?string $userAgent = 'TestBrowser',
    ): ResponseEvent {
        $request = Request::create($path, $method);

        if ($ipAddress !== null) {
            $request->server->set('REMOTE_ADDR', $ipAddress);
        } else {
            $request->server->remove('REMOTE_ADDR');
        }

        if ($userAgent !== null) {
            $request->headers->set('User-Agent', $userAgent);
        } else {
            $request->headers->remove('User-Agent');
        }

        if ($isAjax) {
            $request->headers->set(
                'X-Requested-With',
                'XMLHttpRequest'
            );
        }

        $response = new Response(
            '',
            $statusCode,
            ['Content-Type' => $contentType]
        );

        return new ResponseEvent(
            $this->createStub(HttpKernelInterface::class),
            $request,
            $requestType,
            $response
        );
    }
}
