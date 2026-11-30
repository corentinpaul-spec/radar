<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Category;
use App\Entity\Link;
use App\Enum\Type\DescriptionOrigin;
use App\Service\AiLinkProposal;
use App\Service\AiLinkReviser;

/** Relecture par Claude Code : reclasser, réécrire une description de l'IA, sans jamais annoncer. */
final class AiLinkReviserTest extends AiTestCase
{
    public function testReclassifiesAnAnnouncedLinkWithoutAnnouncingItAgain(): void
    {
        $old = $this->category();
        $new = $this->category();
        $link = $this->link([$old]);
        $announcedAt = new \DateTimeImmutable('2026-11-01 10:00');
        $link->markAnnounced($announcedAt);
        $this->entityManager()->flush();
        $pass = $this->pass();

        self::assertTrue($this->reviser()->reclassify($pass, $link, [$new->getName()]));

        $saved = $this->reload($link);
        self::assertSame([$new->getName()], self::names($saved));
        self::assertEquals($announcedAt, $saved->getAnnouncedAt());
        self::assertTrue($saved->isMarkedAi());
        self::assertNotificationCount(0);
        self::assertSame(['reclassified'], self::entryTypes($pass));
        self::assertSame(
            \sprintf('%s → %s', $old->getName(), $new->getName()),
            $pass->getEntries()[0]['detail'] ?? null,
        );
    }

    public function testReclassifyingAnUnclassifiedLinkIsLeftToClassify(): void
    {
        $link = $this->link();
        $pass = $this->pass();

        self::assertFalse($this->reviser()->reclassify($pass, $link, [$this->category()->getName()]));

        self::assertTrue($this->reload($link)->isUnclassified());
        self::assertNotificationCount(0);
        self::assertSame(['skipped'], self::entryTypes($pass));
    }

    public function testReclassifyingWithTheSameCategoriesIsSkipped(): void
    {
        $category = $this->category();
        $link = $this->link([$category]);
        $pass = $this->pass();

        self::assertFalse($this->reviser()->reclassify($pass, $link, [mb_strtoupper($category->getName())]));

        self::assertSame(['skipped'], self::entryTypes($pass));
    }

    public function testReclassifyingNeedsOneToThreeCategories(): void
    {
        $link = $this->link([$category = $this->category()]);
        $pass = $this->pass();

        self::assertFalse($this->reviser()->reclassify($pass, $link, []));
        self::assertFalse($this->reviser()->reclassify($pass, $link, ['A', 'B', 'C', 'D']));

        self::assertSame([$category->getName()], self::names($this->reload($link)));
        self::assertSame(['failure', 'failure'], self::entryTypes($pass));
    }

    public function testReclassifyingCreatesAndJournalsAnUnknownCategory(): void
    {
        $link = $this->link([$this->category()]);
        $name = 'Surveiller un worker ' . uniqid();
        $pass = $this->pass();

        self::assertTrue($this->reviser()->reclassify($pass, $link, [$name]));

        self::assertSame([$name], self::names($this->reload($link)));
        self::assertSame(['category_created', 'reclassified'], self::entryTypes($pass));
    }

    public function testRewritesAnAiDescriptionAndJournalsTheFormerOne(): void
    {
        $link = $this->link([$this->category()]);
        $link->describeByAi('Ancienne phrase.');
        $this->entityManager()->flush();
        $pass = $this->pass();

        self::assertTrue($this->reviser()->redescribe($pass, $link, 'Nouvelle phrase.'));

        $saved = $this->reload($link);
        self::assertSame('Nouvelle phrase.', $saved->getDescription());
        self::assertSame(DescriptionOrigin::Ai, $saved->getDescriptionOrigin());
        self::assertNotificationCount(0);
        self::assertSame('Nouvelle phrase. (remplace : Ancienne phrase.)', $pass->getEntries()[0]['detail'] ?? null);
    }

    public function testNeverRewritesADescriptionFromThePage(): void
    {
        $link = $this->link([$this->category()], ['description' => 'Phrase de la page.']);
        $pass = $this->pass();

        self::assertFalse($this->reviser()->redescribe($pass, $link, 'Phrase de l\'IA.'));

        self::assertSame('Phrase de la page.', $this->reload($link)->getDescription());
        self::assertSame(['skipped'], self::entryTypes($pass));
    }

    public function testRefusesAnEmptyOrTooLongDescription(): void
    {
        $link = $this->link([$this->category()]);
        $link->describeByAi('Phrase.');
        $this->entityManager()->flush();
        $pass = $this->pass();

        self::assertFalse($this->reviser()->redescribe($pass, $link, '  '));
        self::assertFalse($this->reviser()->redescribe(
            $pass,
            $link,
            str_repeat('a', AiLinkProposal::DESCRIPTION_MAX_LENGTH + 1),
        ));

        self::assertSame('Phrase.', $this->reload($link)->getDescription());
        self::assertSame(['failure', 'failure'], self::entryTypes($pass));
    }

    /** @return list<string> */
    private static function names(Link $link): array
    {
        return $link
            ->getCategories()
            ->map(static fn(Category $c): string => $c->getName())
            ->getValues();
    }

    private function reviser(): AiLinkReviser
    {
        return $this->service(AiLinkReviser::class);
    }
}
