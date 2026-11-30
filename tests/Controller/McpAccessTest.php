<?php

declare(strict_types=1);

namespace App\Tests\Controller;

final class McpAccessTest extends McpTestCase
{
    public function testRefusesAMissingOrWrongToken(): void
    {
        $this->post(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize'], null);
        self::assertResponseStatusCodeSame(401);

        $this->post(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize'], 'mauvais-jeton');
        self::assertResponseStatusCodeSame(401);
    }

    public function testRepeatedRefusalsThrottleTheAddress(): void
    {
        for ($attempt = 0; $attempt < 10; ++$attempt) {
            $this->post(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize'], 'mauvais-jeton');
        }

        $this->post(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize'], self::TOKEN);

        self::assertResponseStatusCodeSame(429);
    }
}
