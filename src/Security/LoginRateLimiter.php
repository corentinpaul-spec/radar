<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RateLimiter\RequestRateLimiterInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

/**
 * Limites de connexion de Symfony (par adresse, par email et adresse), plus une limite par email seul : un pool
 * d'adresses ne permet plus d'essayer des milliers de mots de passe sur un même compte. Contrepartie assumée : qui
 * connaît l'email d'un membre peut bloquer ses connexions pendant une heure.
 */
final readonly class LoginRateLimiter implements RequestRateLimiterInterface
{
    public const int EMAIL_LIMIT = 20;

    public function __construct(
        #[Autowire(service: 'app.login_rate_limiter.address')]
        private RequestRateLimiterInterface $addressLimiter,
        #[Autowire(service: 'limiter.login_email')]
        private RateLimiterFactoryInterface $emailLimiterFactory,
        #[Autowire('%kernel.secret%'), \SensitiveParameter]
        private string $secret,
    ) {}

    #[\Override]
    public function consume(Request $request): RateLimit
    {
        $byEmail = $this->emailLimiterFactory->create($this->emailKey($request))->consume();
        $byAddress = $this->addressLimiter->consume($request);

        return $byEmail->isAccepted() ? $byAddress : $byEmail;
    }

    /** Une connexion réussie remet à zéro les limites par adresse, pas celle de l'email, que l'intrus userait encore. */
    #[\Override]
    public function reset(Request $request): void
    {
        $this->addressLimiter->reset($request);
    }

    private function emailKey(Request $request): string
    {
        $email = mb_strtolower(trim($request->attributes->getString(SecurityRequestAttributes::LAST_USERNAME)));

        return hash_hmac('sha256', $email, $this->secret);
    }
}
