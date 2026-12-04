<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Monolog\Handler\TestHandler;
use Monolog\Logger;

/** Rapports de violation de la phase d'observation : journalisés sur le canal `csp`, réponse vide. */
final class CspReportTest extends LinkWebTestCase
{
    public function testViolationIsLoggedWithoutItsFullBody(): void
    {
        $client = $this->loggedClient();
        $handler = new TestHandler();
        $logger = self::getContainer()->get('monolog.logger.csp');
        self::assertInstanceOf(Logger::class, $logger);
        $logger->pushHandler($handler);

        $client->request(
            'POST',
            '/csp-report',
            server: ['CONTENT_TYPE' => 'application/csp-report'],
            content: (string) json_encode([
                'csp-report' => [
                    'document-uri' => 'https://radar.wip/',
                    'violated-directive' => 'script-src-elem',
                    'blocked-uri' => 'inline',
                    'source-file' => 'https://radar.wip/',
                    'line-number' => 12,
                    'script-sample' => str_repeat('x', times: 10_000),
                ],
            ]),
        );

        self::assertResponseStatusCodeSame(204);
        self::assertTrue($handler->hasWarningThatContains('Violation CSP'));
        $record = $handler->getRecords()[0] ?? self::fail('Aucun rapport journalisé.');
        self::assertSame('script-src-elem', $record->context['directive'] ?? null);
        self::assertSame('inline', $record->context['blocked'] ?? null);
        self::assertArrayNotHasKey('script-sample', $record->context);
    }

    public function testAnonymousReportIsNotLogged(): void
    {
        $client = self::createClient();

        $client->request('POST', '/csp-report', content: '{"csp-report":{}}');

        self::assertResponseRedirects('/login');
    }
}
