<?php

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class EnTetesSecurite
{
    public const string ATTRIBUT_NONCE = 'csp_nonce';

    public function __construct(
        #[Autowire('%kernel.debug%')] private readonly bool $debug,
        private readonly RequestStack $requestStack,
    ) {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 512)]
    public function genererNonce(RequestEvent $event): void
    {
        $requete = $event->getRequest();

        if ($requete->attributes->has(self::ATTRIBUT_NONCE)) {
            return;
        }

        $nonce = $event->isMainRequest()
            ? bin2hex(random_bytes(16))
            : $this->requestStack->getMainRequest()?->attributes->get(self::ATTRIBUT_NONCE);

        if (null !== $nonce) {
            $requete->attributes->set(self::ATTRIBUT_NONCE, $nonce);
        }
    }

    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function ajouterEnTetes(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $requete = $event->getRequest();
        $entetes = $event->getResponse()->headers;

        $entetes->set('X-Content-Type-Options', 'nosniff');
        $entetes->set('X-Frame-Options', 'DENY');
        $entetes->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $entetes->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $entetes->set('Cross-Origin-Opener-Policy', 'same-origin');

        if ($requete->isSecure()) {
            $entetes->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $nonce = $requete->attributes->get(self::ATTRIBUT_NONCE);

        if (null === $nonce || ($this->debug && $requete->attributes->has('exception'))) {
            return;
        }

        $entetes->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-".$nonce."'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: https://lh3.googleusercontent.com https://img.itch.zone",
            "font-src 'self'",
            "connect-src 'self' https://*.backblazeb2.com https://*.ably.io wss://*.ably.io https://*.ably.net wss://*.ably.net https://*.ably-realtime.com wss://*.ably-realtime.com",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "object-src 'none'",
        ]));
    }
}
