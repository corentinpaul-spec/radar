<?php

declare(strict_types=1);

namespace App\Search;

use App\Entity\Category;
use App\Enum\Type\FeedType;
use App\Enum\Type\LinkFamily;
use App\Enum\Type\LinkSort;
use App\Enum\Type\Team;

/**
 * Filtres du fil en entonnoir : recherche, équipes, catégories, familles et types. Les valeurs d'un même filtre
 * s'additionnent (OU), les filtres se cumulent (ET) ; un filtre vide ne restreint rien.
 * Un lien appartient à une équipe si l'une de ses catégories a cette équipe ; un lien à classer n'en a aucune.
 * Le tri ne restreint rien : il suit le filtre pour que les pastilles et la pagination le gardent.
 */
final readonly class LinkFilter
{
    /**
     * @param list<Team>       $teams
     * @param list<Category>   $categories
     * @param list<FeedType>   $types
     * @param list<LinkFamily> $families
     */
    public function __construct(
        public SearchQuery $query,
        public array $teams = [],
        public array $categories = [],
        public array $types = [],
        public bool $unclassified = false,
        public array $families = [],
        public LinkSort $sort = LinkSort::Recent,
    ) {}

    public function withoutTeams(): self
    {
        return new self(
            $this->query,
            [],
            $this->categories,
            $this->types,
            $this->unclassified,
            $this->families,
            $this->sort,
        );
    }

    public function withoutCategories(): self
    {
        return new self(
            $this->query,
            $this->teams,
            [],
            $this->types,
            $this->unclassified,
            $this->families,
            $this->sort,
        );
    }

    public function withoutTypes(): self
    {
        return new self(
            $this->query,
            $this->teams,
            $this->categories,
            [],
            $this->unclassified,
            $this->families,
            $this->sort,
        );
    }

    /** @param list<LinkFamily> $families */
    public function withFamilies(array $families): self
    {
        return new self(
            $this->query,
            $this->teams,
            $this->categories,
            $this->types,
            $this->unclassified,
            $families,
            $this->sort,
        );
    }

    public function onlyUnclassified(): self
    {
        return new self(
            $this->query,
            $this->teams,
            $this->categories,
            $this->types,
            unclassified: true,
            families: $this->families,
            sort: $this->sort,
        );
    }

    public function withSort(LinkSort $sort): self
    {
        return new self(
            $this->query,
            $this->teams,
            $this->categories,
            $this->types,
            $this->unclassified,
            $this->families,
            $sort,
        );
    }
}
