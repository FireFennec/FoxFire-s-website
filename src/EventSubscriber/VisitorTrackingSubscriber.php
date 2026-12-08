<?php

namespace App\EventSubscriber;

use App\Service\VisitorTrackingService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class VisitorTrackingSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly VisitorTrackingService $visitorTrackingService,
        private readonly Security $security,
        private readonly LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => ['onKernelResponse', -5],
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $response = $event->getResponse();

        if (!$request->isMethod('GET')) {
            return;
        }

        if (!$response->isSuccessful()) {
            return;
        }

        if ($request->isXmlHttpRequest()) {
            return;
        }

        if ($this->security->isGranted('ROLE_SUPER_ADMIN')) {
            return;
        }

        $path = $request->getPathInfo();

        if (
            str_starts_with($path, '/admin')
            || str_starts_with($path, '/api')
            || str_starts_with($path, '/_')
        ) {
            return;
        }

        $contentType = $response->headers->get('Content-Type', '');

        if (!str_starts_with($contentType, 'text/html')) {
            return;
        }

        $ipAddress = $request->getClientIp();
        $userAgent = $request->headers->get('User-Agent');

        if ($ipAddress === null || $userAgent === null || $userAgent === '') {
            return;
        }

        try {
            $visitorToken = $this->visitorTrackingService
                ->generateVisitorToken($ipAddress, $userAgent);

            $this->visitorTrackingService->trackVisitor($visitorToken);
        } catch (\Exception $exception) {
            $this->logger->warning('Visitor tracking failed.', [
                'exception_type' => $exception::class,
            ]);
        }
    }
}
