<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\LoginRateLimiter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Security\Http\RateLimiter\DefaultLoginRateLimiter;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

/** Un pool d'adresses ne contourne plus la limite : un même email est plafonné toutes adresses confondues. */
final class LoginRateLimiterTest extends TestCase
{
    public function testAttemptsOnOneEmailAreCappedWhateverTheAddress(): void
    {
        $limiter = self::limiter();
        for ($attempt = 1; $attempt <= LoginRateLimiter::EMAIL_LIMIT; ++$attempt) {
            self::assertTrue(
                $limiter->consume(self::loginAttempt('Marie@Example.com', '203.0.113.' . $attempt))->isAccepted(),
            );
        }

        self::assertFalse($limiter->consume(self::loginAttempt(' marie@example.com ', '198.51.100.7'))->isAccepted());
        self::assertTrue($limiter->consume(self::loginAttempt('karim@example.com', '198.51.100.7'))->isAccepted());
    }

    public function testDefaultLimitsByAddressStillApply(): void
    {
        $limiter = self::limiter();
        for ($attempt = 0; $attempt < 5; ++$attempt) {
            $limiter->consume(self::loginAttempt('marie@example.com', '203.0.113.9'));
        }

        self::assertFalse($limiter->consume(self::loginAttempt('marie@example.com', '203.0.113.9'))->isAccepted());
    }

    private static function limiter(): LoginRateLimiter
    {
        $factory = static fn(
            string $id,
            string $policy,
            int $limit,
            string $interval,
        ): RateLimiterFactory => new RateLimiterFactory([
            'id' => $id,
            'policy' => $policy,
            'limit' => $limit,
            'interval' => $interval,
        ], new InMemoryStorage());

        return new LoginRateLimiter(
            new DefaultLoginRateLimiter(
                $factory(id: 'login_ip', policy: 'fixed_window', limit: 25, interval: '15 minutes'),
                $factory(id: 'login_email_ip', policy: 'fixed_window', limit: 5, interval: '15 minutes'),
                'secret',
            ),
            $factory(
                id: 'login_email',
                policy: 'sliding_window',
                limit: LoginRateLimiter::EMAIL_LIMIT,
                interval: '1 hour',
            ),
            'secret',
        );
    }

    private static function loginAttempt(string $email, string $ip): Request
    {
        $request = Request::create('/login', 'POST', server: ['REMOTE_ADDR' => $ip]);
        $request->attributes->set(SecurityRequestAttributes::LAST_USERNAME, $email);

        return $request;
    }
}
