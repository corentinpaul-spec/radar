<?php

declare(strict_types=1);

namespace App\Service;

use App\Ai\AiAdvisorException;
use App\Ai\LinkAdvisor;
use App\Entity\AiPass;
use App\Entity\Category;
use App\Entity\Link;
use App\Enum\Type\AiPassEntryType;
use App\Repository\AiLinkRepository;
use App\Repository\CategoryRepository;

/**
 * Classement d'un passage de Radar : au plus `LINK_LIMIT` liens éligibles (à compléter, puis jamais tentés, puis les plus
 * récents), envoyés à l'IA par lots de `BATCH_SIZE` puis appliqués lien par lien : catégories et description s'il en
 * manque, famille « skill » s'il n'a jamais été examiné. Une proposition invalide n'écarte que son lien. Les lots
 * limitent la portée d'une page piégée aux autres liens de son appel.
 */
final readonly class AiLinkPass
{
    public const int LINK_LIMIT = 30;
    public const int BATCH_SIZE = 10;

    public function __construct(
        private AiLinkRepository $linkRepository,
        private CategoryRepository $categoryRepository,
        private LinkAdvisor $advisor,
        private AiLinkCurator $curator,
        private AiPassJournal $journal,
    ) {}

    /** @throws AiAdvisorException quand l'IA ne répond pas : les lots déjà appliqués restent, les suivants attendent */
    public function classify(AiPass $pass): void
    {
        foreach (array_chunk($this->linkRepository->findEligible(self::LINK_LIMIT), self::BATCH_SIZE) as $links) {
            $this->classifyBatch($pass, $links);
        }
    }

    /**
     * @param list<Link> $links
     *
     * @throws AiAdvisorException quand l'IA ne répond pas : aucun lien du lot n'est modifié
     */
    private function classifyBatch(AiPass $pass, array $links): void
    {
        if ([] === $links) {
            return;
        }

        // Relu à chaque lot : l'IA a pu créer une catégorie au lot précédent.
        $categoryNames = array_map(
            static fn(Category $category): string => $category->getName(),
            $this->categoryRepository->findAllOrderedByName(),
        );
        $advice = $this->advisor->advise($links, $categoryNames);
        $this->linkRepository->markAttempted($links, $pass->getStartedAt());
        $items = [];
        foreach ($advice->items as $item) {
            $items[$item->linkId] ??= $item;
        }

        foreach ($links as $link) {
            $item = $items[(int) $link->getId()] ?? null;
            if (null === $item) {
                $this->journal->record(
                    $pass,
                    AiPassEntryType::Failure,
                    AiLinkCurator::label($link),
                    'Aucune proposition de l\'IA pour ce lien.',
                );

                continue;
            }

            if ($link->isUnclassified() || null === $link->getDescription()) {
                $this->curator->complete($pass, $link, $item->categories, $item->description);
            }

            if (null !== $link->getSkillOrigin()) {
                continue;
            }

            if (null === $item->skill) {
                $this->journal->record(
                    $pass,
                    AiPassEntryType::Failure,
                    AiLinkCurator::label($link),
                    'L\'IA n\'a pas dit si ce lien est une skill.',
                );

                continue;
            }

            $this->curator->markSkill($pass, $link, $item->skill);
        }
    }
}
