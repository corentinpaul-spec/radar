<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/**
 * Jeton de l'accès MCP : un secret d'environnement, comparé en temps constant, qui authentifie l'admin permanent.
 * Sans secret ou sans admin permanent configuré, tout jeton est refusé.
 */
final readonly class McpTokenHandler implements AccessTokenHandlerInterface
{
    private const int MIN_TOKEN_LENGTH = 32;

    public function __construct(
        #[Autowire(env: 'RADAR_MCP_TOKEN'), \SensitiveParameter]
        private string $token,
        #[Autowire(env: 'RADAR_ADMIN_EMAIL')]
        private string $adminEmail,
    ) {}

    #[\Override]
    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        // Un secret trop court (moins de 32 caractères) vaut un secret absent : l'accès reste fermé.
        if (
            \strlen($this->token) < self::MIN_TOKEN_LENGTH
            || '' === trim($this->adminEmail)
            || !hash_equals($this->token, $accessToken)
        ) {
            throw new BadCredentialsException('Jeton MCP invalide.');
        }

        return new UserBadge(trim($this->adminEmail));
    }
}
