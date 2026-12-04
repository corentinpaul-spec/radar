<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\User;
use App\Security\UnknownUserTimingListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;

/** Un email inconnu coûte un hash, comme un email connu : le temps de réponse ne dit plus qui a un compte. */
final class UnknownUserTimingListenerTest extends TestCase
{
    public function testUnknownEmailIsHashedBeforeBeingRefused(): void
    {
        $hasher = $this->createMock(PasswordHasherInterface::class);
        $hasher->expects($this->once())->method('hash')->with('mot-de-passe-essayé');

        $this->expectException(UserNotFoundException::class);

        $this->listener($hasher)->hashForUnknownUser($this->event(
            static fn(): never => throw new UserNotFoundException(),
        ));
    }

    public function testKnownEmailIsLeftToTheUsualCheck(): void
    {
        $hasher = $this->createMock(PasswordHasherInterface::class);
        $hasher->expects($this->never())->method('hash');

        $this->listener($hasher)->hashForUnknownUser($this->event(
            static fn(): User => new User()->setEmail('marie@example.com'),
        ));
    }

    private function listener(PasswordHasherInterface $hasher): UnknownUserTimingListener
    {
        $factory = $this->createStub(PasswordHasherFactoryInterface::class);
        $factory->method('getPasswordHasher')->willReturn($hasher);

        return new UnknownUserTimingListener($factory);
    }

    private function event(\Closure $loader): CheckPassportEvent
    {
        return new CheckPassportEvent(
            $this->createStub(AuthenticatorInterface::class),
            new Passport(new UserBadge('marie@example.com', $loader), new PasswordCredentials('mot-de-passe-essayé')),
        );
    }
}
