<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\McpTokenHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;

final class McpTokenHandlerTest extends TestCase
{
    public function testTheConfiguredTokenAuthenticatesThePermanentAdmin(): void
    {
        $badge = new McpTokenHandler('secret', ' admin@example.com ')->getUserBadgeFrom('secret');

        self::assertSame('admin@example.com', $badge->getUserIdentifier());
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function refusals(): iterable
    {
        yield 'mauvais jeton' => ['secret', 'admin@example.com', 'autre'];
        yield 'secret non configuré' => ['', 'admin@example.com', ''];
        yield 'admin permanent non configuré' => ['secret', '', 'secret'];
    }

    #[DataProvider('refusals')]
    public function testEverythingElseIsRefused(
        #[\SensitiveParameter]
        string $token,
        string $adminEmail,
        #[\SensitiveParameter]
        string $given,
    ): void {
        $this->expectException(BadCredentialsException::class);

        new McpTokenHandler($token, $adminEmail)->getUserBadgeFrom($given);
    }
}
