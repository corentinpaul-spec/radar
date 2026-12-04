<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\AiPass;
use App\Entity\Category;
use App\Enum\Type\AiPassEntryType;
use App\Enum\Type\AiPassTrigger;
use App\Exception\CategoryNameTakenException;
use App\Exception\CategoryNotEmptyException;
use App\Repository\AiPassRepository;
use Psr\Clock\ClockInterface;

/**
 * Remise en cohérence du référentiel par l'IA, à la demande de l'admin permanent (passage manuel ou Claude Code) :
 * renommages et fusions appliqués aussitôt, sans annonce, et inscrits au journal du passage.
 */
final readonly class AiCategoryCurator
{
    /**
     * Une fusion ne se défait pas : au plus ce nombre sur 24 h glissantes, tous passages confondus (Radar et Claude
     * Code), pour qu'ouvrir un nouveau passage ne lève pas la limite. Les suivantes attendent.
     */
    public const int MAX_MERGES_PER_DAY = 3;

    /** Une page piégée dans les exemples ne fait pas renommer tout le référentiel en un passage. */
    public const int MAX_RENAMES_PER_PASS = 10;

    public function __construct(
        private CategoryManager $categoryManager,
        private CategoryMerger $categoryMerger,
        private AiPassJournal $journal,
        private AiPassRepository $passRepository,
        private ClockInterface $clock,
    ) {}

    /** @return bool `true` si la catégorie a été renommée */
    public function rename(AiPass $pass, Category $category, string $name): bool
    {
        self::assertMayReorganize($pass);
        $oldName = $category->getName();
        if ($pass->countEntries(AiPassEntryType::CategoryRenamed) >= self::MAX_RENAMES_PER_PASS) {
            $this->journal->record(
                $pass,
                AiPassEntryType::Skipped,
                $oldName,
                \sprintf(
                    'Plafond de %d renommages par passage atteint : à proposer plus tard.',
                    self::MAX_RENAMES_PER_PASS,
                ),
            );

            return false;
        }

        $name = trim($name);
        if ('' === $name || mb_strlen($name) > AiLinkProposal::CATEGORY_NAME_MAX_LENGTH) {
            $this->journal->record(
                $pass,
                AiPassEntryType::Failure,
                $oldName,
                \sprintf('Nouveau nom vide ou de plus de %d caractères.', AiLinkProposal::CATEGORY_NAME_MAX_LENGTH),
            );

            return false;
        }

        if ($name === $oldName) {
            $this->journal->record($pass, AiPassEntryType::Skipped, $oldName, 'Nom inchangé.');

            return false;
        }

        try {
            $this->categoryManager->rename($category, $name);
        } catch (CategoryNameTakenException $exception) {
            $this->journal->record(
                $pass,
                AiPassEntryType::Failure,
                $oldName,
                $exception->getMessage() . ' Une fusion convient mieux.',
            );

            return false;
        }

        $this->journal->record($pass, AiPassEntryType::CategoryRenamed, $oldName, $category->getName());

        return true;
    }

    /** @return bool `true` si les catégories ont été fusionnées */
    public function merge(AiPass $pass, Category $absorbed, Category $target): bool
    {
        self::assertMayReorganize($pass);
        $label = \sprintf('%s → %s', $absorbed->getName(), $target->getName());
        if ($absorbed === $target) {
            $this->journal->record(
                $pass,
                AiPassEntryType::Failure,
                $label,
                'Une catégorie ne se fusionne pas avec elle-même.',
            );

            return false;
        }

        $since = $this->clock->now()->modify('-24 hours');
        if (
            $this->passRepository->countEntriesSince(AiPassEntryType::CategoriesMerged, $since)
            >= self::MAX_MERGES_PER_DAY
        ) {
            $this->journal->record(
                $pass,
                AiPassEntryType::Skipped,
                $label,
                \sprintf('Plafond de %d fusions sur 24 h atteint : à proposer plus tard.', self::MAX_MERGES_PER_DAY),
            );

            return false;
        }

        $moved = $this->categoryMerger->merge($absorbed, $target);
        $this->journal->record(
            $pass,
            AiPassEntryType::CategoriesMerged,
            $label,
            \sprintf('%d lien%s déplacé%2$s.', $moved, $moved > 1 ? 's' : ''),
        );

        return true;
    }

    /** @return bool `true` si la catégorie, vide, a été supprimée */
    public function delete(AiPass $pass, Category $category): bool
    {
        self::assertMayReorganize($pass);
        $name = $category->getName();
        try {
            $this->categoryManager->remove($category);
        } catch (CategoryNotEmptyException $exception) {
            $this->journal->record($pass, AiPassEntryType::Skipped, $name, $exception->getMessage());

            return false;
        }

        $this->journal->record($pass, AiPassEntryType::CategoryDeleted, $name, null);

        return true;
    }

    private static function assertMayReorganize(AiPass $pass): void
    {
        AiPassJournal::assertRunning($pass);
        if (AiPassTrigger::Scheduled === $pass->getTrigger()) {
            throw new \LogicException('Un passage planifié ne renomme, ne fusionne ni ne supprime de catégorie.');
        }
    }
}
