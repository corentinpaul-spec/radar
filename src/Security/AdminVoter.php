<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Service\AdminManager;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Relit le compte à chaque décision : il est rechargé depuis la base à chaque requête, donc un statut admin accordé ou
 * retiré s'applique tout de suite, sans reconnexion.
 * Pas de cache en propriété : en mode worker, il survivrait d'une requête à l'autre.
 *
 * @extends Voter<string, mixed>
 */
final class AdminVoter extends Voter
{
    public const string ADMIN = 'RADAR_ADMIN';
    public const string PERMANENT_ADMIN = 'RADAR_PERMANENT_ADMIN';

    public function __construct(
        private readonly AdminManager $adminManager,
    ) {}

    #[\Override]
    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::ADMIN === $attribute || self::PERMANENT_ADMIN === $attribute;
    }

    #[\Override]
    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        #[\SensitiveParameter]
        TokenInterface $token,
        ?Vote $vote = null,
    ): bool {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        return self::PERMANENT_ADMIN === $attribute
            ? $this->adminManager->isPermanent($user)
            : $this->adminManager->isAdmin($user);
    }
}
