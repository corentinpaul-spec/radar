<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Link;
use App\Entity\User;
use App\Enum\Type\DescriptionOrigin;
use App\Enum\Type\SourceType;
use App\Service\Preview\LinkPreview;
use PHPUnit\Framework\TestCase;

final class LinkTest extends TestCase
{
    public function testDescriptionFromThePageIsMarkedAsSuch(): void
    {
        $link = $this->link();

        $link->applyPreview(new LinkPreview(description: 'Une description'), null, null, new \DateTimeImmutable());

        self::assertSame(DescriptionOrigin::Page, $link->getDescriptionOrigin());
    }

    public function testLinkWithoutDescriptionHasNoOrigin(): void
    {
        $link = $this->link();
        $link->applyPreview(new LinkPreview(description: 'Ancienne'), null, null, new \DateTimeImmutable());

        $link->applyPreview(new LinkPreview(title: 'Sans description'), null, null, new \DateTimeImmutable());

        self::assertNull($link->getDescriptionOrigin());
    }

    public function testFailedPreviewKeepsTheDescriptionAndItsOrigin(): void
    {
        $link = $this->link();
        $link->applyPreview(new LinkPreview(description: 'Une description'), null, null, new \DateTimeImmutable());

        $link->markPreviewUnavailable(new \DateTimeImmutable());

        self::assertSame('Une description', $link->getDescription());
        self::assertSame(DescriptionOrigin::Page, $link->getDescriptionOrigin());
    }

    public function testRefreshedPreviewKeepsTheAiDescription(): void
    {
        $link = $this->link();
        $link->describeByAi('Décrit par l\'IA.');

        $link->applyPreview(
            new LinkPreview(description: 'Description de la page'),
            null,
            null,
            new \DateTimeImmutable(),
        );

        self::assertSame('Décrit par l\'IA.', $link->getDescription());
        self::assertSame(DescriptionOrigin::Ai, $link->getDescriptionOrigin());
        self::assertTrue($link->isMarkedAi());
    }

    public function testRefreshedPreviewReplacesAPageDescription(): void
    {
        $link = $this->link();
        $link->applyPreview(new LinkPreview(description: 'Ancienne'), null, null, new \DateTimeImmutable());

        $link->applyPreview(new LinkPreview(description: 'Nouvelle'), null, null, new \DateTimeImmutable());

        self::assertSame('Nouvelle', $link->getDescription());
    }

    public function testAiNeverOverwritesADescription(): void
    {
        $link = $this->link();
        $link->applyPreview(new LinkPreview(description: 'De la page'), null, null, new \DateTimeImmutable());

        $this->expectException(\LogicException::class);

        $link->describeByAi('De l\'IA');
    }

    public function testLinkClassifiedByAMemberIsNotMarked(): void
    {
        self::assertFalse($this->link()->isMarkedAi());
    }

    private function link(): Link
    {
        return new Link(
            'https://example.com/article',
            'https://example.com/article',
            [],
            new User()->setEmail('marie@example.com'),
            new \DateTimeImmutable(),
            SourceType::Article,
        );
    }
}
