<?php

declare(strict_types=1);

namespace App\Search;

use App\Entity\Category;
use App\Enum\Type\FeedType;
use App\Enum\Type\LinkFamily;
use App\Enum\Type\LinkSort;
use App\Enum\Type\Team;

/**
 * Filtres choisis sur le fil et adresse de chaque pastille du tiroir : une pastille ajoute ou retire sa valeur,
 * « Toutes » vide le filtre. Les doublons d'une adresse tapée à la main sont ignorés.
 */
final readonly class FeedSelection
{
    /** Filtres de l'adresse ; ses familles sont celles de l'adresse, vides pour le défaut. */
    public LinkFilter $chosen;

    /** @var list<LinkFamily> familles affichées : celles de l'adresse, sinon `LinkFamily::byDefault()` */
    public array $families;

    /** Les familles de l'adresse écartent des liens : toutes cochées, elles ne filtrent rien. */
    public bool $narrowsFamilies;

    public bool $filtered;

    /** Valeurs choisies pour le badge du bouton Filtres. */
    public int $activeCount;

    public function __construct(
        private string $q,
        LinkFilter $chosen,
    ) {
        $this->chosen = new LinkFilter(
            $chosen->query,
            self::unique($chosen->teams),
            self::unique($chosen->categories),
            self::unique($chosen->types),
            $chosen->unclassified,
            self::unique($chosen->families),
            $chosen->sort,
        );
        $this->families = [] === $this->chosen->families ? LinkFamily::byDefault() : $this->chosen->families;
        $this->narrowsFamilies =
            [] !== $this->chosen->families && \count($this->chosen->families) < \count(LinkFamily::cases());
        $this->activeCount =
            \count($this->chosen->teams)
            + \count($this->chosen->categories)
            + ($this->narrowsFamilies ? \count($this->chosen->families) : 0)
            + \count($this->chosen->types)
            + ($this->chosen->unclassified ? 1 : 0);
        $this->filtered = 0 !== $this->activeCount || [] !== $this->chosen->families || !$chosen->query->isEmpty();
    }

    /** Page courante, ou la même avec un autre tri : changer de tri garde les filtres et repart de la première page. */
    public function current(?LinkSort $sort = null): FeedLink
    {
        return null === $sort
            ? FeedLink::to($this->q, $this->chosen)
            : FeedLink::to($this->q, $this->chosen->withSort($sort), $sort === $this->chosen->sort);
    }

    /** Les catégories des autres équipes tombent. */
    public function teamChip(?Team $team): FeedLink
    {
        $teams = self::toggle($this->chosen->teams, $team);
        $filter = $this->chosen;

        return FeedLink::to(
            $this->q,
            new LinkFilter(
                $filter->query,
                $teams,
                array_values(array_filter(
                    $filter->categories,
                    static fn(Category $category): bool => (
                        [] === $teams
                        || \in_array($category->getTeam(), $teams, strict: true)
                    ),
                )),
                $filter->types,
                $filter->unclassified,
                $filter->families,
                $filter->sort,
            ),
            self::isChosen($filter->teams, $team),
        );
    }

    /** Un lien à classer n'a pas de catégorie : choisir une catégorie quitte « À classer ». */
    public function categoryChip(?Category $category): FeedLink
    {
        $filter = $this->chosen;

        return FeedLink::to(
            $this->q,
            new LinkFilter(
                $filter->query,
                $filter->teams,
                self::toggle($filter->categories, $category),
                $filter->types,
                families: $filter->families,
                sort: $filter->sort,
            ),
            self::isChosen($filter->categories, $category),
        );
    }

    /** « Toutes » coche les trois familles ; revenir au défaut retire la famille de l'adresse. */
    public function familyChip(?LinkFamily $family): FeedLink
    {
        $shown = null === $family ? LinkFamily::cases() : self::toggle($this->families, $family);
        $families = array_values(array_filter(LinkFamily::cases(), static fn(LinkFamily $case): bool => \in_array(
            $case,
            $shown,
            strict: true,
        )));

        return FeedLink::to(
            $this->q,
            $this->chosen->withFamilies($families === LinkFamily::byDefault() ? [] : $families),
            null === $family
                ? \count($this->families) === \count(LinkFamily::cases())
                : \in_array($family, $this->families, strict: true),
        );
    }

    public function typeChip(?FeedType $type): FeedLink
    {
        $filter = $this->chosen;

        return FeedLink::to(
            $this->q,
            new LinkFilter(
                $filter->query,
                $filter->teams,
                $filter->categories,
                self::toggle($filter->types, $type),
                $filter->unclassified,
                $filter->families,
                $filter->sort,
            ),
            self::isChosen($filter->types, $type),
        );
    }

    /** « À classer » n'a de sens que sur le fil : la pastille quitte les catégories. */
    public function unclassifiedChip(): FeedLink
    {
        $filter = $this->chosen;

        return FeedLink::to(
            $this->q,
            new LinkFilter(
                $filter->query,
                $filter->teams,
                types: $filter->types,
                unclassified: !$filter->unclassified,
                families: $filter->families,
                sort: $filter->sort,
            ),
            $filter->unclassified,
        );
    }

    /**
     * @template T of object
     *
     * @param list<T> $values
     *
     * @return list<T>
     */
    private static function unique(array $values): array
    {
        return array_values(array_filter(
            $values,
            static fn(object $value, int $index): bool => array_search($value, $values, strict: true) === $index,
            ARRAY_FILTER_USE_BOTH,
        ));
    }

    /**
     * Valeur ajoutée ou retirée ; « Toutes » (`null`) vide le filtre.
     *
     * @template T of object
     *
     * @param list<T> $values
     * @param T|null  $value
     *
     * @return list<T>
     */
    private static function toggle(array $values, ?object $value): array
    {
        if (null === $value) {
            return [];
        }

        return (
            \in_array($value, $values, strict: true)
                ? array_values(array_filter($values, static fn(object $chosen): bool => $chosen !== $value))
                : [...$values, $value]
        );
    }

    /**
     * « Toutes » (`null`) est cochée quand le filtre est vide.
     *
     * @param list<object> $values
     */
    private static function isChosen(array $values, ?object $value): bool
    {
        return null === $value ? [] === $values : \in_array($value, $values, strict: true);
    }
}
