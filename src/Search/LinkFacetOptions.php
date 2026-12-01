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
            'teams' => $this->teams($filter->withoutTeams()),
            'categories' => $this->categories($filter->withoutCategories(), $filter->teams),
            'families' => $this->families($filter->withFamilies([])),
            'types' => $this->types($filter->withoutTypes()),
            // Un lien à classer n'a pas de catégorie : la pastille n'a pas de sens une fois des catégories choisies.
            'unclassified' => [] === $filter->categories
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
     * Catégories des équipes filtrées (toutes sans équipe), dans l'ordre alphabétique français :
     * SQLite trie à l'octet (majuscules avant minuscules, accents après « z », « 10 » avant « 2 »).
     *
     * @param list<Team> $teams
     *
     * @return list<array{category: ?Category, count: int}>
     */
    private function categories(LinkFilter $filter, array $teams): array
    {
        $counts = $this->facetRepository->countByCategory($filter);

        $categories = array_values(array_filter(
            $this->categoryRepository->findAllOrderedByName(),
            static fn(Category $category): bool => (
                [] === $teams
                || \in_array($category->getTeam(), $teams, strict: true)
            ),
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
