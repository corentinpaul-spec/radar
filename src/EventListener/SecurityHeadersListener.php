<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Le Caddy hôte ne pose aucun en-tête : sans `frame-ancestors`, les boutons du back office, des POST en un clic, sont
 * encadrables. `isSecure()` reste fiable derrière Caddy grâce à `SYMFONY_TRUSTED_PROXIES`.
 *
 * La politique complète (scripts au nonce lu par les templates dans l'attribut `csp_nonce`) est d'abord posée en
 * `Report-Only` : les violations remontent à `/csp-report` sans rien bloquer. `frame-ancestors`, ignoré dans une
 * politique `Report-Only`, reste appliqué par l'en-tête bloquant.
 */
final readonly class SecurityHeadersListener
{
    public const string NONCE_ATTRIBUTE = 'csp_nonce';

    public function __construct(
        #[Autowire('%kernel.secret%'), \SensitiveParameter]
        private string $secret,
    ) {}

    /**
     * Turbo garde la politique du premier chargement et recopie sur les scripts des pages suivantes le nonce de leur
     * réponse : le nonce suit donc la session (HMAC de son cookie, comme Rails pour Turbo), aléatoire sans session.
     * Lu sur le cookie, sans démarrer la session, qui rendrait privées les réponses publiques. Après la session
     * (priorité 128), avant le pare-feu et les limiteurs : une page rendue après un refus a aussi son nonce.
     */
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 64)]
    public function generateNonce(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest()) {
            return;
        }

        $sessionId = $request->hasSession() ? $request->cookies->getString($request->getSession()->getName()) : '';
        $nonce = '' === $sessionId
            ? bin2hex(random_bytes(16))
            : substr(hash_hmac('sha256', 'csp-nonce|' . $sessionId, $this->secret), offset: 0, length: 32);
        $request->attributes->set(self::NONCE_ATTRIBUTE, $nonce);
    }

    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function addHeaders(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $headers = $event->getResponse()->headers;
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Content-Security-Policy', "frame-ancestors 'none'");
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $nonce = $event->getRequest()->attributes->getString(self::NONCE_ATTRIBUTE);
        if ('' !== $nonce) {
            $headers->set('Content-Security-Policy-Report-Only', self::policy($nonce));
        }

        if ($event->getRequest()->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
    }

    private static function policy(string $nonce): string
    {
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-" . $nonce . "'",
            // Classes Tailwind arbitraires et styles posés par Flowbite et Turbo : les styles inline restent permis.
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data:",
            'frame-src https://www.youtube-nocookie.com',
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            'report-uri /csp-report',
        ]);
    }
}
