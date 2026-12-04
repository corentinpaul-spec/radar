<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\McpTokenHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;

final class McpTokenHandlerTest extends TestCase
{
    /** 32 caractères, le minimum accepté. */
    private const string TOKEN = '0123456789abcdef0123456789abcdef';

    public function testTheConfiguredTokenAuthenticatesThePermanentAdmin(): void
    {
        $badge = new McpTokenHandler(self::TOKEN, ' admin@example.com ')->getUserBadgeFrom(self::TOKEN);

        self::assertSame('admin@example.com', $badge->getUserIdentifier());
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function refusals(): iterable
    {
        yield 'mauvais jeton' => [self::TOKEN, 'admin@example.com', 'autre'];
        yield 'secret non configuré' => ['', 'admin@example.com', ''];
        yield 'admin permanent non configuré' => [self::TOKEN, '', self::TOKEN];
        yield 'secret de moins de 32 caractères' => [
            substr(self::TOKEN, offset: 1),
            'admin@example.com',
            substr(self::TOKEN, offset: 1),
        ];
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
