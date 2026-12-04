<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Enum\Type\Team;
use App\Exception\EmailAlreadyUsedException;
use App\Exception\ProtectedAccountException;
use App\Form\Model\UserEdition;
use App\Repository\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Comptes membres : créés par un admin depuis le back office, ou par la commande `app:user:create` pour le premier
 * compte d'une installation vide (les fixtures purgent la base).
 */
final readonly class UserManager
{
    public function __construct(
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private AdminManager $adminManager,
    ) {}

    /** @throws EmailAlreadyUsedException quand l'email a déjà un compte, quelle que soit sa casse */
    public function create(string $email, #[\SensitiveParameter] string $plainPassword, ?Team $team, bool $admin): User
    {
        $email = $this->normalizeEmail($email);
        if (null !== $this->userRepository->findOneByEmailIgnoringCase($email)) {
            throw new EmailAlreadyUsedException();
        }

        $user = new User();
        $user->setEmail($email);
        $user->setRoles(['ROLE_USER']);
        $user->setTeam($team);
        $user->setAdmin($admin);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->requirePasswordChange();
        $this->userRepository->save($user);

        return $user;
    }

    /**
     * @throws EmailAlreadyUsedException quand l'email est celui d'un autre compte, quelle que soit sa casse
     * @throws ProtectedAccountException quand le statut admin est retiré à l'admin permanent
     */
    public function update(User $user, UserEdition $edition): void
    {
        $email = $this->normalizeEmail((string) $edition->email);

        $owner = $this->userRepository->findOneByEmailIgnoringCase($email);
        if (null !== $owner && $owner !== $user) {
            throw new EmailAlreadyUsedException();
        }

        if (!$edition->admin && $this->adminManager->isPermanent($user)) {
            throw new ProtectedAccountException('L\'admin permanent garde toujours le statut admin.');
        }

        $user->setEmail($email);
        $user->setTeam($edition->team);
        $user->setAdmin($edition->admin);
        $this->userRepository->save($user);
    }

    /**
     * Mot de passe provisoire défini par un admin : le membre devra le changer. Révoque aussi la clé de l'extension,
     * un compte repris ne garde pas l'accès par l'API.
     */
    public function changePassword(User $user, #[\SensitiveParameter] string $plainPassword): void
    {
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->requirePasswordChange();
        $user->revokeExtensionKey();
        $this->userRepository->save($user);
    }

    /** Mot de passe choisi par le membre lui-même : définitif. Révoque aussi la clé de l'extension. */
    public function changeOwnPassword(User $user, #[\SensitiveParameter] string $plainPassword): void
    {
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->confirmPasswordChange();
        $user->revokeExtensionKey();
        $this->userRepository->save($user);
    }

    /** @throws ProtectedAccountException quand l'admin permanent est visé */
    public function deactivate(User $user): void
    {
        if ($this->adminManager->isPermanent($user)) {
            throw new ProtectedAccountException('L\'admin permanent ne peut pas être désactivé.');
        }

        $user->deactivate();
        // Une réactivation ne doit pas rendre valide une clé de moins de 90 jours.
        $user->revokeExtensionKey();
        $this->userRepository->save($user);
    }

    public function activate(User $user): void
    {
        $user->activate();
        $this->userRepository->save($user);
    }

    /** @return non-empty-string */
    private function normalizeEmail(string $email): string
    {
        $email = mb_strtolower(trim($email));
        if ('' === $email) {
            throw new \InvalidArgumentException('L\'email d\'un compte ne peut pas être vide.');
        }

        return $email;
    }
}
