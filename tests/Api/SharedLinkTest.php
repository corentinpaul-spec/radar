<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Enum\Type\LinkChannel;
use App\Repository\LinkRepository;

final class SharedLinkTest extends ExtensionApiTestCase
{
    public function testSharedUrlArrivesUnclassifiedAndUnannounced(): void
    {
        $member = $this->member();
        $url = 'https://example.com/article-' . uniqid('iphone-');

        $body = $this->api('POST', '/api/extension/shared-links', $this->keyFor($member), ['url' => $url]);

        self::assertResponseStatusCodeSame(201);
        self::assertIsInt($body['id'] ?? null);
        self::assertSame('http://localhost/liens/' . $body['id'], $body['cardUrl'] ?? null);
        $link = $this->links()->find($body['id']);
        self::assertNotNull($link);
        self::assertSame($url, $link->getUrl());
        self::assertSame($member->getEmail(), $link->getPostedBy()->getEmail());
        self::assertTrue($link->isUnclassified());
        self::assertSame(LinkChannel::Ios, $link->getChannel());
        self::assertNull($link->getAnnouncedAt());
        self::assertNotificationCount(0);
    }

    public function testFirstLinkOfSharedTextIsKept(): void
    {
        $url = 'https://www.youtube.com/watch?v=' . uniqid('v');

        $body = $this->api('POST', '/api/extension/shared-links', $this->keyFor($this->member()), [
            'text' => 'Titre de la vidéo ' . $url . ' et https://example.com/autre',
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame($url, $body['url'] ?? null);
    }

    public function testShareWithoutLinkIsRefused(): void
    {
        $body = $this->api('POST', '/api/extension/shared-links', $this->keyFor($this->member()), [
            'text' => 'Rien à voir ici',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('Aucun lien trouvé dans le partage.', self::violations($body));
    }

    public function testAddressRefusedByRadarIsRefused(): void
    {
        $this->api('POST', '/api/extension/shared-links', $this->keyFor($this->member()), [
            'url' => 'https://intranet/page',
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testDuplicateIsRefusedAndLeavesTheExistingLinkUntouched(): void
    {
        $key = $this->keyFor($this->member());
        $url = 'https://example.com/' . uniqid('doublon-');
        $first = $this->api('POST', '/api/extension/links', $key, [
            'url' => $url,
            'categories' => [$this->categoryId('IA')],
        ]);

        $this->api('POST', '/api/extension/shared-links', $key, ['url' => $url]);

        self::assertResponseStatusCodeSame(409);
        $existing = $this->links()->find($first['id'] ?? null);
        self::assertNotNull($existing);
        self::assertCount(1, $existing->getCategories());
        self::assertSame(LinkChannel::Extension, $existing->getChannel());
    }

    public function testKeyIsRequired(): void
    {
        $this->api('POST', '/api/extension/shared-links', null, ['url' => 'https://example.com/' . uniqid()]);
        self::assertResponseStatusCodeSame(401);

        $this->api('POST', '/api/extension/shared-links', 'cle-inconnue', ['url' => 'https://example.com/' . uniqid()]);
        self::assertResponseStatusCodeSame(401);
    }

    private function links(): LinkRepository
    {
        $repository = self::getContainer()->get(LinkRepository::class);
        self::assertInstanceOf(LinkRepository::class, $repository);

        return $repository;
    }
}
