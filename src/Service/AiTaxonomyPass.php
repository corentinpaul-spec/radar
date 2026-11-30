<?php

declare(strict_types=1);

namespace App\Service;

use App\Ai\AiAdvisorException;
use App\Ai\TaxonomyAdvice;
use App\Ai\TaxonomyAdvisor;
use App\Entity\AiPass;
use App\Enum\Type\AiPassEntryType;
use App\Repository\AiLinkRepository;
use App\Repository\CategoryRepository;

/**
 * Mise en cohérence du référentiel d'un passage manuel : un appel à l'IA, puis les fusions avant les renommages.
 * Un échec de l'IA est noté au journal sans défaire le classement déjà fait.
 */
final readonly class AiTaxonomyPass
{
    public const int SAMPLE_TITLES = 5;

    public function __construct(
        private CategoryRepository $categoryRepository,
        private AiLinkRepository $linkRepository,
        private TaxonomyAdvisor $advisor,
        private AiCategoryCurator $curator,
        private AiPassJournal $journal,
    ) {}

    public function reorganize(AiPass $pass): void
    {
        $categories = $this->categoryRepository->findAllOrderedByName();
        if (\count($categories) < 2) {
            return;
        }

        try {
            $advice = $this->advisor->advise($this->linkRepository->summarize($categories, self::SAMPLE_TITLES));
        } catch (AiAdvisorException $exception) {
            $this->journal->record($pass, AiPassEntryType::Failure, 'Mise en cohérence', $exception->getMessage());

            return;
        }

        $this->apply($pass, $advice);
    }

    private function apply(AiPass $pass, TaxonomyAdvice $advice): void
    {
        foreach ($advice->merges as $merge) {
            $absorbed = $this->categoryRepository->find($merge->absorbedId);
            $target = $this->categoryRepository->find($merge->targetId);
            if (null === $absorbed || null === $target) {
                $this->rejected($pass, \sprintf('Fusion #%d → #%d', $merge->absorbedId, $merge->targetId));

                continue;
            }

            $this->curator->merge($pass, $absorbed, $target);
        }

        foreach ($advice->renames as $rename) {
            $category = $this->categoryRepository->find($rename->categoryId);
            if (null === $category) {
                $this->rejected($pass, \sprintf('Renommage #%d', $rename->categoryId));

                continue;
            }

            $this->curator->rename($pass, $category, $rename->name);
        }
    }

    private function rejected(AiPass $pass, string $label): void
    {
        $this->journal->record($pass, AiPassEntryType::Failure, $label, 'Catégorie inconnue ou déjà absorbée.');
    }
}
