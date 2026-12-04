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
        self::assertSelectorTextContains('[data-test="mcp-config-file"]', '"url": "http://localhost/mcp"');
        // Session isolée : ni outil intégré (shell, fichiers, web), ni autre serveur MCP que Radar.
        self::assertSelectorTextContains(
            '[data-test="mcp-launch-command"]',
            'claude --tools "" --strict-mcp-config --mcp-config radar-mcp.json',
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
