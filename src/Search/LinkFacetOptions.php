<?php

declare(strict_types=1);

namespace App\Search;

use App\Entity\Category;
use App\Enum\Type\FeedType;
use App\Enum\Type\LinkFamily;
use App\Enum\Type\Team;
use App\Repository\CategoryRepository;
use App\Repository\LinkFacetRepository;

/**
 * Pastilles de la barre de filtres en entonnoir : chaque option compte les liens qu'on obtiendrait en la choisissant,
 * les autres filtres restant actifs.
 *
 * @phpstan-type Facets array{
 *     teams: list<array{team: ?Team, count: int}>,
 *     categories: list<array{category: ?Category, count: int}>,
 *     families: list<array{family: ?LinkFamily, count: int}>,
 *     types: list<array{type: ?FeedType, count: int}>,
 *     unclassified: int,
 * }
 */
final readonly class LinkFacetOptions
{
    public function __construct(
        private LinkFacetRepository $facetRepository,
        private CategoryRepository $categoryRepository,
    ) {}

    /** @return Facets */
    public function build(LinkFilter $filter): array
    {
        return [
            'teams' => $this->teams($filter->withoutTeam()),
            'categories' => $this->categories($filter->withoutCategory(), $filter->team),
            'families' => $this->families($filter->withFamily(null)),
            'types' => $this->types($filter->withoutType()),
            // Un lien à classer n'a pas de catégorie : la pastille n'a pas de sens sur la page d'une catégorie.
            'unclassified' => null === $filter->category
                ? $this->facetRepository->countMatching($filter->onlyUnclassified())
                : 0,
        ];
    }

    /** @return list<array{team: ?Team, count: int}> */
    private function teams(LinkFilter $filter): array
    {
        $counts = $this->facetRepository->countByTeam($filter);

        $options = [['team' => null, 'count' => $this->facetRepository->countMatching($filter)]];
        foreach (Team::cases() as $team) {
            $options[] = ['team' => $team, 'count' => $counts[$team->value] ?? 0];
        }

        return $options;
    }

    /**
     * Catégories de l'équipe filtrée (toutes sans équipe), dans l'ordre alphabétique français :
     * SQLite trie à l'octet (majuscules avant minuscules, accents après « z », « 10 » avant « 2 »).
     *
     * @return list<array{category: ?Category, count: int}>
     */
    private function categories(LinkFilter $filter, ?Team $team): array
    {
        $counts = $this->facetRepository->countByCategory($filter);

        $categories = array_values(array_filter(
            $this->categoryRepository->findAllOrderedByName(),
            static fn(Category $category): bool => null === $team || $category->getTeam() === $team,
        ));
        $collator = new \Collator('fr_FR');
        $collator->setAttribute(\Collator::NUMERIC_COLLATION, \Collator::ON);
        usort(
            $categories,
            static fn(Category $a, Category $b): int => (int) $collator->compare($a->getName(), $b->getName()),
        );

        $options = [['category' => null, 'count' => $this->facetRepository->countMatching($filter)]];
        foreach ($categories as $category) {
            $options[] = ['category' => $category, 'count' => $counts[(int) $category->getId()] ?? 0];
        }

        return $options;
    }

    /** @return list<array{family: ?LinkFamily, count: int}> */
    private function families(LinkFilter $filter): array
    {
        $counts = $this->facetRepository->countByFamily($filter);

        $options = [['family' => null, 'count' => $this->facetRepository->countMatching($filter)]];
        foreach (LinkFamily::cases() as $family) {
            $options[] = ['family' => $family, 'count' => $counts[$family->value] ?? 0];
        }

        return $options;
    }

    /** @return list<array{type: ?FeedType, count: int}> */
    private function types(LinkFilter $filter): array
    {
        $counts = $this->facetRepository->countByType($filter);

        $options = [['type' => null, 'count' => $this->facetRepository->countMatching($filter)]];
        foreach (FeedType::cases() as $type) {
            $options[] = ['type' => $type, 'count' => $counts[$type->value] ?? 0];
        }

        return $options;
    }
}
