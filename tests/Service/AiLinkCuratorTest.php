<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Category;
use App\Enum\Type\DescriptionOrigin;
use App\Repository\CategoryRepository;
use App\Service\AiLinkCurator;
use App\Service\AiLinkProposal;

final class AiLinkCuratorTest extends AiTestCase
{
    public function testClassifiesDescribesMarksAndAnnouncesAnUnclassifiedLink(): void
    {
        $category = $this->category();
        $link = $this->link();
        $pass = $this->pass();

        self::assertTrue($this->curator()->complete($pass, $link, [$category->getName()], 'Une phrase utile.'));

        $saved = $this->reload($link);
        self::assertSame(
            [$category->getName()],
            $saved
                ->getCategories()
                ->map(static fn(Category $c): string => $c->getName())
                ->getValues(),
        );
        self::assertSame('Une phrase utile.', $saved->getDescription());
        self::assertSame(DescriptionOrigin::Ai, $saved->getDescriptionOrigin());
        self::assertTrue($saved->isMarkedAi());
        self::assertNotNull($saved->getAnnouncedAt());
        self::assertNotificationCount(1);
        self::assertStringContainsString('Complété par l\'IA', (string) self::getNotifierMessage()?->getSubject());
        self::assertSame(['described', 'classified'], self::entryTypes($pass));
    }

    public function testUnknownCategoryIsCreatedWithoutTeamAndJournaled(): void
    {
        $name = 'Mesurer un besoin ' . uniqid();
        $link = $this->link();
        $pass = $this->pass();

        $this->curator()->complete($pass, $link, [$name], null);

        $created = $this->service(CategoryRepository::class)->findOneBy(['name' => $name]) ?? self::fail(
            'Catégorie non créée.',
        );
        self::assertNull($created->getTeam());
        self::assertSame(['category_created', 'classified'], self::entryTypes($pass));
    }

    public function testOnlyDescribesAClassifiedLinkWithoutAnnouncingItAgain(): void
    {
        $category = $this->category();
        $link = $this->link([$category]);
        $pass = $this->pass();

        self::assertTrue($this->curator()->complete($pass, $link, ['Autre besoin ' . uniqid()], 'Décrit par l\'IA.'));

        $saved = $this->reload($link);
        self::assertCount(1, $saved->getCategories());
        self::assertNull($saved->getAiClassifiedAt());
        self::assertSame('Décrit par l\'IA.', $saved->getDescription());
        self::assertTrue($saved->isMarkedAi());
        self::assertNotificationCount(0);
        self::assertSame(['described'], self::entryTypes($pass));
    }

    public function testNeverReplacesAnExistingDescription(): void
    {
        $link = $this->link([], ['description' => 'Description de la page.']);
        $pass = $this->pass();

        $this->curator()->complete($pass, $link, [$this->category()->getName()], 'Description de l\'IA.');

        self::assertSame('Description de la page.', $this->reload($link)->getDescription());
        self::assertSame(['classified'], self::entryTypes($pass));
    }

    public function testMoreThanThreeCategoriesFailsWithoutTouchingTheLink(): void
    {
        $link = $this->link();
        $pass = $this->pass();
        $before = \count($this->service(CategoryRepository::class)->findAll());

        self::assertFalse($this->curator()->complete(
            $pass,
            $link,
            ['Un ' . uniqid(), 'Deux', 'Trois', 'Quatre'],
            'Phrase.',
        ));

        self::assertTrue($this->reload($link)->isUnclassified());
        self::assertCount($before, $this->service(CategoryRepository::class)->findAll());
        self::assertSame(['failure'], self::entryTypes($pass));
    }

    public function testTooLongDescriptionFails(): void
    {
        $link = $this->link([$this->category()]);
        $pass = $this->pass();

        $this->curator()->complete($pass, $link, [], str_repeat('a', AiLinkProposal::DESCRIPTION_MAX_LENGTH + 1));

        self::assertNull($this->reload($link)->getDescription());
        self::assertSame(['failure'], self::entryTypes($pass));
    }

    public function testSeededLinkIsDescribedAndClassifiedButNeverAnnounced(): void
    {
        $link = $this->link([], ['seeded' => true]);

        $this->curator()->complete($this->pass(), $link, [$this->category()->getName()], 'Phrase.');

        self::assertNull($this->reload($link)->getAnnouncedAt());
        self::assertNotificationCount(0);
    }

    public function testPendingPreviewIsLeftForLater(): void
    {
        $link = $this->link([], ['pending' => true]);
        $pass = $this->pass();

        self::assertFalse($this->curator()->complete($pass, $link, [$this->category()->getName()], 'Phrase.'));

        self::assertTrue($this->reload($link)->isUnclassified());
        self::assertSame(['skipped'], self::entryTypes($pass));
    }

    private function curator(): AiLinkCurator
    {
        return $this->service(AiLinkCurator::class);
    }
}
