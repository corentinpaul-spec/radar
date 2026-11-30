<?php

declare(strict_types=1);

namespace App\Tests\Controller;

/** Documentation de l'accès MCP : lisible par tout membre depuis le menu, sans jamais afficher le jeton. */
final class McpHelpControllerTest extends AdminLinkListWebTestCase
{
    public function testMemberReachesTheHelpPageFromTheMenu(): void
    {
        $client = $this->memberClient();
        $crawler = $client->request('GET', '/');

        $client->click($crawler->filter('a[data-test="mcp-help-link"]')->link());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains(
            '[data-test="mcp-add-command"]',
            'claude mcp add --transport http radar http://localhost/mcp',
        );
        self::assertSelectorCount(13, '[data-test="mcp-tool"]');
        self::assertSelectorExists('[data-test="mcp-token-configured"]');
        self::assertStringNotContainsString('jeton-mcp-de-test', (string) $client->getResponse()->getContent());
    }

    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $client = self::createClient();

        $client->request('GET', '/aide/mcp');

        self::assertResponseRedirects('/login');
    }
}
