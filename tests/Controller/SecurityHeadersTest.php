<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Repository\UserRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SecurityHeadersTest extends WebTestCase
{
    /** @return iterable<string, array{string, int}> */
    public static function responses(): iterable
    {
        yield 'page HTML' => ['/login', 200];
        yield 'API sans clé' => ['/api/extension/categories', 401];
        yield 'média sans connexion' => ['/media/previews/' . str_repeat('a', times: 64) . '.webp', 302];
        yield 'bandeau absent' => ['/annonces/bandeaux/' . str_repeat('a', times: 64) . '.jpg', 404];
    }

    #[DataProvider('responses')]
    public function testEveryResponseForbidsFraming(string $path, int $status): void
    {
        // En debug, `ErrorListener::removeCspHeader()` retire la CSP des erreurs : la prod seule fait foi.
        $client = self::createClient(['debug' => false]);

        $client->request('GET', $path);

        self::assertResponseStatusCodeSame($status);
        self::assertResponseHeaderSame('X-Frame-Options', 'DENY');
        self::assertResponseHeaderSame('Content-Security-Policy', "frame-ancestors 'none'");
        self::assertResponseHeaderSame('Referrer-Policy', 'strict-origin-when-cross-origin');
        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        self::assertResponseHeaderSame('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    /** Phase d'observation : la politique complète est rapportée, pas appliquée ; le nonce est celui des scripts. */
    public function testPageScriptsCarryTheNonceOfTheReportOnlyPolicy(): void
    {
        $client = self::createClient(['debug' => false]);

        $crawler = $client->request('GET', '/login');

        $policy = (string) $client->getResponse()->headers->get('Content-Security-Policy-Report-Only');
        self::assertMatchesRegularExpression("/script-src 'self' 'nonce-([a-f0-9]{32})'/", $policy);
        $matches = [];
        preg_match("/'nonce-([a-f0-9]{32})'/", $policy, $matches);
        $nonce = $matches[1] ?? self::fail('Nonce absent de la politique.');
        self::assertStringContainsString("object-src 'none'", $policy);
        self::assertStringContainsString('report-uri /csp-report', $policy);
        $scripts = $crawler->filter('head script');
        self::assertGreaterThan(0, $scripts->count());
        foreach ($scripts as $script) {
            self::assertInstanceOf(\DOMElement::class, $script);
            self::assertSame($nonce, $script->getAttribute('nonce'));
        }
        self::assertSelectorExists(sprintf('meta[name="csp-nonce"][content="%s"]', $nonce));
    }

    /**
     * Turbo recopie sur les scripts des pages suivantes le nonce de leur réponse, alors que la politique du document
     * reste celle du premier chargement : le nonce d'un membre connecté ne change pas d'une page à l'autre.
     */
    public function testNonceStaysTheSameWithinASession(): void
    {
        $client = self::createClient(['debug' => false]);
        $users = self::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $users);
        $user = $users->findOneByEmail('admin@example.com');
        self::assertNotNull($user);
        $client->loginUser($user);

        $client->request('GET', '/');
        $first = $client->getResponse()->headers->get('Content-Security-Policy-Report-Only');
        $client->request('GET', '/sources');

        self::assertNotNull($first);
        self::assertSame($first, $client->getResponse()->headers->get('Content-Security-Policy-Report-Only'));
    }

    public function testEachAnonymousPageGetsItsOwnNonce(): void
    {
        $client = self::createClient(['debug' => false]);

        $client->request('GET', '/login');
        $first = $client->getResponse()->headers->get('Content-Security-Policy-Report-Only');
        $client->request('GET', '/login');

        self::assertNotSame($first, $client->getResponse()->headers->get('Content-Security-Policy-Report-Only'));
    }

    public function testHstsIsSentOverHttps(): void
    {
        $client = self::createClient();

        $client->request('GET', '/login', server: ['HTTPS' => 'on']);

        self::assertResponseHeaderSame('Strict-Transport-Security', 'max-age=31536000');
    }

    public function testHstsIsNotSentOverHttp(): void
    {
        $client = self::createClient();

        $client->request('GET', '/login');

        self::assertResponseNotHasHeader('Strict-Transport-Security');
    }
}
