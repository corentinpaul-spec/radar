<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * En test, les compteurs vivent dans un pool `array` du conteneur, vidé entre deux requêtes : les jetons sont consommés
 * juste avant l'unique requête, un POST direct (jeton CSRF sans état validé par l'`Origin`).
 */
final class LinkRateLimitTest extends LinkWebTestCase
{
    public function testMemberBeyondThirtyLinksAnHourIsRefused(): void
    {
        $client = $this->loggedClient();
        $categoryId = $this->categoryId('Symfony');
        $limiter = self::getContainer()->get('limiter.link_submission');
        self::assertInstanceOf(RateLimiterFactoryInterface::class, $limiter);
        $limiter->create('admin@example.com')->consume(30);
        $url = 'https://example.com/' . uniqid('quota-');

        $client->request(
            'POST',
            '/liens/ajouter',
            ['link' => ['url' => $url, 'categories' => [$categoryId], '_token' => 'csrf-token']],
            server: ['HTTP_ORIGIN' => 'http://localhost'],
        );

        self::assertResponseStatusCodeSame(429);
        self::assertStringContainsString(
            'Trop de liens ajoutés en une heure',
            (string) $client->getResponse()->getContent(),
        );
        $client->request('GET', '/?q=' . rawurlencode($url));
        self::assertSelectorNotExists('[data-test="link-card"]');
    }
}
