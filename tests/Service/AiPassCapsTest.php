<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\AiPass;
use App\Entity\Category;
use App\Enum\Type\AiPassEntryType;
use App\Service\AiCategoryCurator;
use App\Service\AiLinkReviser;
use App\Service\AiPassJournal;

/**
 * Plafonds par passage : une page piégée ne peut pas faire renommer tout le référentiel ni reclasser tous les liens
 * en un passage (passage manuel de Radar ou Claude Code).
 */
final class AiPassCapsTest extends AiTestCase
{
    public function testRenamingBeyondTheCapOfThePassIsSkipped(): void
    {
        $pass = $this->pass();
        $this->record($pass, AiPassEntryType::CategoryRenamed, AiCategoryCurator::MAX_RENAMES_PER_PASS);
        $category = $this->category();
        $name = $category->getName();

        self::assertFalse($this->service(AiCategoryCurator::class)->rename($pass, $category, 'Renommé ' . uniqid()));

        self::assertSame($name, $category->getName());
        self::assertSame('skipped', array_last($pass->getEntries())['type'] ?? null);
    }

    public function testRenamingBelowTheCapStillWorks(): void
    {
        $pass = $this->pass();
        $this->record($pass, AiPassEntryType::CategoryRenamed, AiCategoryCurator::MAX_RENAMES_PER_PASS - 1);

        self::assertTrue($this->service(AiCategoryCurator::class)->rename(
            $pass,
            $this->category(),
            'Renommé ' . uniqid(),
        ));
    }

    public function testRevisionsBeyondTheCapOfThePassAreSkipped(): void
    {
        $pass = $this->pass();
        $this->record($pass, AiPassEntryType::Reclassified, AiLinkReviser::MAX_REVISIONS_PER_PASS - 1);
        $this->record($pass, AiPassEntryType::Redescribed, count: 1);
        $old = $this->category();
        $link = $this->link([$old]);

        self::assertFalse($this->service(AiLinkReviser::class)->reclassify(
            $pass,
            $link,
            [$this->category()->getName()],
        ));

        self::assertSame(
            [$old->getName()],
            array_map(
                static fn(Category $category): string => $category->getName(),
                $this->reload($link)->getCategories()->getValues(),
            ),
        );
        self::assertSame('skipped', array_last($pass->getEntries())['type'] ?? null);
    }

    private function record(AiPass $pass, AiPassEntryType $type, int $count): void
    {
        for ($entry = 0; $entry < $count; ++$entry) {
            $this->service(AiPassJournal::class)->record($pass, $type, 'Déjà fait ' . $entry, null);
        }
    }
}
