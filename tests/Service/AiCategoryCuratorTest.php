<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Category;
use App\Enum\Type\AiPassTrigger;
use App\Repository\CategoryRepository;
use App\Service\AiCategoryCurator;
use App\Service\AiPassJournal;

final class AiCategoryCuratorTest extends AiTestCase
{
    public function testRenamingAnnouncesNothing(): void
    {
        $this->link([$category = $this->category()]);

        $this->curator()->rename($this->pass(), $category, 'Renommé ' . uniqid());

        self::assertNotificationCount(0);
    }

    public function testRenamesACategoryAndJournalsBothNames(): void
    {
        $category = $this->category('Mobile ' . uniqid());
        $oldName = $category->getName();
        $pass = $this->pass();

        self::assertTrue($this->curator()->rename($pass, $category, 'Tester une app ' . uniqid()));

        self::assertSame('category_renamed', $pass->getEntries()[0]['type'] ?? null);
        self::assertSame($oldName, $pass->getEntries()[0]['label'] ?? null);
        self::assertSame($category->getName(), $pass->getEntries()[0]['detail'] ?? null);
    }

    public function testRenamingToATakenNameFailsAndSuggestsAMerge(): void
    {
        $taken = $this->category();
        $category = $this->category();
        $name = $category->getName();
        $pass = $this->pass();

        self::assertFalse($this->curator()->rename($pass, $category, mb_strtoupper($taken->getName())));

        self::assertSame($name, $category->getName());
        self::assertSame(['failure'], self::entryTypes($pass));
        self::assertStringContainsString('fusion', $pass->getEntries()[0]['detail'] ?? '');
    }

    public function testMergeMovesLinksAndJournalsTheCount(): void
    {
        $absorbed = $this->category();
        $target = $this->category();
        $link = $this->link([$absorbed]);
        $pass = $this->pass();

        self::assertTrue($this->curator()->merge($pass, $absorbed, $target));

        self::assertSame(
            [$target->getId()],
            $this
                ->reload($link)
                ->getCategories()
                ->map(static fn(Category $c): ?int => $c->getId())
                ->getValues(),
        );
        self::assertSame('1 lien déplacé.', $pass->getEntries()[0]['detail'] ?? null);
    }

    public function testAtMostThreeMergesPerDayAcrossPasses(): void
    {
        for ($merge = 0; $merge < AiCategoryCurator::MAX_MERGES_PER_DAY; ++$merge) {
            $earlier = $this->pass(AiPassTrigger::Mcp);
            self::assertTrue($this->curator()->merge($earlier, $this->category(), $this->category()));
            $this->service(AiPassJournal::class)->finish($earlier);
        }

        $pass = $this->pass(AiPassTrigger::Mcp);
        $absorbed = $this->category();

        self::assertFalse($this->curator()->merge($pass, $absorbed, $this->category()));
        self::assertNotNull($this->service(CategoryRepository::class)->find((int) $absorbed->getId()));
        self::assertSame('skipped', array_last($pass->getEntries())['type'] ?? null);
    }

    public function testMergingACategoryWithItselfFails(): void
    {
        $category = $this->category();
        $pass = $this->pass();

        self::assertFalse($this->curator()->merge($pass, $category, $category));

        self::assertNotNull($this->service(CategoryRepository::class)->find((int) $category->getId()));
        self::assertSame(['failure'], self::entryTypes($pass));
    }

    public function testDeletesAnEmptyCategoryWithoutAnnouncing(): void
    {
        $category = $this->category();
        $id = (int) $category->getId();
        $pass = $this->pass();

        self::assertTrue($this->curator()->delete($pass, $category));

        self::assertNull($this->service(CategoryRepository::class)->find($id));
        self::assertNotificationCount(0);
        self::assertSame(['category_deleted'], self::entryTypes($pass));
    }

    public function testNeverDeletesACategoryThatStillHasLinks(): void
    {
        $category = $this->category();
        $this->link([$category]);
        $pass = $this->pass();

        self::assertFalse($this->curator()->delete($pass, $category));

        self::assertNotNull($this->service(CategoryRepository::class)->find((int) $category->getId()));
        self::assertSame(['skipped'], self::entryTypes($pass));
        self::assertStringContainsString('1 lien', $pass->getEntries()[0]['detail'] ?? '');
    }

    public function testScheduledPassNeverReorganizes(): void
    {
        $this->expectException(\LogicException::class);

        $this->curator()->rename($this->pass(AiPassTrigger::Scheduled), $this->category(), 'Nouveau nom');
    }

    private function curator(): AiCategoryCurator
    {
        return $this->service(AiCategoryCurator::class);
    }
}
