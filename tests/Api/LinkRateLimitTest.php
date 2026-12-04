<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Entity\User;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/** Une clé volée ne peut pas inonder Radar et Chat : 30 liens par heure et par membre, extension et iPhone confondus. */
final class LinkRateLimitTest extends ExtensionApiTestCase
{
    public function testExtensionGets429BeyondThirtyLinksAnHour(): void
    {
        $member = $this->exhausted();

        $body = $this->api('POST', '/api/extension/links', $this->keyFor($member), [
            'url' => 'https://example.com/' . uniqid('quota-'),
            'categories' => [$this->categoryId('IA')],
        ]);

        self::assertResponseStatusCodeSame(429);
        self::assertStringContainsString('Trop de liens ajoutés en une heure', (string) ($body['detail'] ?? ''));
    }

    public function testIphoneShareGets429BeyondThirtyLinksAnHour(): void
    {
        $member = $this->exhausted();

        $this->api('POST', '/api/extension/shared-links', $this->keyFor($member), [
            'url' => 'https://example.com/' . uniqid('quota-'),
        ]);

        self::assertResponseStatusCodeSame(429);
    }

    /** Le pool `array` des compteurs est vidé entre deux requêtes : les jetons sont consommés juste avant l'unique appel. */
    private function exhausted(): User
    {
        $member = $this->member();
        $limiter = self::getContainer()->get('limiter.link_submission');
        self::assertInstanceOf(RateLimiterFactoryInterface::class, $limiter);
        $limiter->create($member->getUserIdentifier())->consume(30);

        return $member;
    }
}
