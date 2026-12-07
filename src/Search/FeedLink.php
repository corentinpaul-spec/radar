<?php

declare(strict_types=1);

namespace App\Search;

use App\Entity\Category;
use App\Enum\Type\FeedType;
use App\Enum\Type\LinkFamily;
use App\Enum\Type\LinkSort;
use App\Enum\Type\Team;

/** Adresse d'une pastille du tiroir de filtres, ou de la page courante : route et paramètres pour `path()`. */
final readonly class FeedLink
{
    /** @param array<string, mixed> $parameters */
    private function __construct(
        public string $route,
        public array $parameters,
        public bool $active,
    ) {}

    /** Une seule catégorie garde sa page `/categories/{id}`, plusieurs passent par le fil. */
    public static function to(string $q, LinkFilter $filter, bool $active = false): self
    {
        $parameters = array_filter(
            [
                'q' => $q,
                'team' => array_map(static fn(Team $team): string => $team->value, $filter->teams),
                'famille' => array_map(static fn(LinkFamily $family): string => $family->value, $filter->families),
                'type' => array_map(static fn(FeedType $type): string => $type->value, $filter->types),
                'a-classer' => $filter->unclassified ? 1 : null,
                'tri' => LinkSort::Recent === $filter->sort ? null : $filter->sort->value,
            ],
            static fn(mixed $value): bool => '' !== $value && [] !== $value && null !== $value,
        );
        $ids = array_map(static fn(Category $category): int => (int) $category->getId(), $filter->categories);

        return 1 === \count($ids)
            ? new self('app_category_show', ['id' => $ids[0]] + $parameters, $active)
            : new self('app_page', $parameters + ([] === $ids ? [] : ['categorie' => $ids]), $active);
    }
}
