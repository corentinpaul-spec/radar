<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\AdminManager;
use App\Service\UserManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** La clé de l'extension ne survit ni à un changement de mot de passe, ni à une désactivation. */
final class UserManagerKeyRevocationTest extends TestCase
{
    /** Un compte repris n'est pas rendu à moitié : la clé créée par l'intrus tombe avec le mot de passe. */
    public function testNewPasswordRevokesTheExtensionKey(): void
    {
        $user = $this->userWithKey();

        $this->manager()->changePassword($user, 'nouveau-mot-de-passe');

        self::assertNull($user->getExtensionKeyHash());
    }

    /** Sans quoi une réactivation rendrait valide une clé de moins de 90 jours. */
    public function testDeactivationRevokesTheExtensionKeyAndReactivationDoesNotRestoreIt(): void
    {
        $user = $this->userWithKey();
        $manager = $this->manager();

        $manager->deactivate($user);
        $manager->activate($user);

        self::assertNull($user->getExtensionKeyHash());
    }

    private function manager(): UserManager
    {
        return new UserManager(
            $this->createStub(UserRepository::class),
            $this->createStub(UserPasswordHasherInterface::class),
            new AdminManager('admin@example.com'),
        );
    }

    private function userWithKey(): User
    {
        $user = new User()->setEmail('marie@example.com');
        $user->replaceExtensionKey(hash(algo: 'sha256', data: 'rdr_cle'), new \DateTimeImmutable());

        return $user;
    }
}
