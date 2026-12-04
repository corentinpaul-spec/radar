<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;

/**
 * Un email inconnu est refusé avant tout calcul de hash, en quelques millisecondes ; un email connu coûte un hash
 * bcrypt ou argon2 : le temps de réponse disait qui a un compte. Un hash du mot de passe essayé aligne les deux.
 */
final readonly class UnknownUserTimingListener
{
    public function __construct(
        private PasswordHasherFactoryInterface $hasherFactory,
    ) {}

    /** Après le chargeur d'utilisateur (1024), avant le contrôle du compte (256), qui lèverait l'exception sans hash. */
    #[AsEventListener(event: CheckPassportEvent::class, priority: 512, dispatcher: 'security.event_dispatcher.main')]
    public function hashForUnknownUser(CheckPassportEvent $event): void
    {
        $passport = $event->getPassport();
        $credentials = $passport->getBadge(PasswordCredentials::class);
        if (!$credentials instanceof PasswordCredentials) {
            return;
        }

        try {
            $passport->getUser();
        } catch (UserNotFoundException $exception) {
            $this->hasherFactory->getPasswordHasher(User::class)->hash($credentials->getPassword());

            throw $exception;
        }
    }
}
