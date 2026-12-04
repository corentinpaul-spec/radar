<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\User;
use App\Enum\Type\Team;
use App\Repository\UserRepository;
use App\Service\AdminManager;
use App\Service\UserManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Un mot de passe choisi par un admin est provisoire : le membre le remplace à sa prochaine connexion. */
final class UserManagerPasswordChangeTest extends TestCase
{
    public function testCreatedAccountMustChangeItsPassword(): void
    {
        $user = $this->manager()->create('marie@example.com', 'provisoire-12', Team::Qa, admin: false);

        self::assertTrue($user->isPasswordChangeRequired());
    }

    public function testPasswordResetByAnAdminMustBeChanged(): void
    {
        $user = new User()->setEmail('marie@example.com');

        $this->manager()->changePassword($user, 'provisoire-12');

        self::assertTrue($user->isPasswordChangeRequired());
    }

    public function testOwnNewPasswordIsFinalAndRevokesTheExtensionKey(): void
    {
        $user = new User()->setEmail('marie@example.com');
        $user->requirePasswordChange();
        $user->replaceExtensionKey(hash(algo: 'sha256', data: 'rdr_cle'), new \DateTimeImmutable());

        $this->manager()->changeOwnPassword($user, 'mon-propre-mot-de-passe');

        self::assertFalse($user->isPasswordChangeRequired());
        self::assertSame('hashed:mon-propre-mot-de-passe', $user->getPassword());
        self::assertNull($user->getExtensionKeyHash());
    }

    private function manager(): UserManager
    {
        $hasher = $this->createStub(UserPasswordHasherInterface::class);
        $hasher
            ->method('hashPassword')
            ->willReturnCallback(static fn(User $_user, string $plain): string => 'hashed:' . $plain);

        return new UserManager(
            $this->createStub(UserRepository::class),
            $hasher,
            new AdminManager('admin@example.com'),
        );
    }
}
