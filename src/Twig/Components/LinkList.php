<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Category;
use App\Entity\Link;
use App\Enum\Type\FeedType;
use App\Enum\Type\LinkFamily;
use App\Enum\Type\Team;
use App\Repository\LinkRepository;
use App\Search\LinkFacetOptions;
use App\Search\LinkFilter;
use App\Search\SearchQuery;
use Doctrine\ORM\Tools\Pagination\WindowPage;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\LiveComponent\Metadata\UrlMapping;

/**
 * Liste de cartes (fil ou catégorie) filtrée en entonnoir : recherche de la topbar, équipe, catégorie (la route), famille et type.
 * `q`, `team`, `famille`, `type` et `page` restent dans l'URL ; les pastilles de filtre sont des liens.
 *
 * @phpstan-import-type Facets from LinkFacetOptions
 */
#[AsLiveComponent]
final class LinkList
{
    use DefaultActionTrait;

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $q = '';

    /** Absente de l'URL tant qu'on est sur la première page. */
    #[LiveProp(url: true)]
    public ?int $page = null;

    #[LiveProp]
    public ?Category $category = null;

    #[LiveProp(url: true)]
    public ?Team $team = null;

    #[LiveProp(url: true)]
    public ?FeedType $type = null;

    #[LiveProp(url: new UrlMapping(as: 'famille'))]
    public ?LinkFamily $family = null;

    /** Liens partagés depuis l'app iPhone et pas encore classés ; `null` plutôt que `false` pour rester absent de l'URL. */
    #[LiveProp(url: new UrlMapping(as: 'a-classer'))]
    public ?bool $unclassified = null;

    /**
     * Fournie au premier rendu par le contrôleur (qui a vérifié la page), recalculée aux rendus suivants.
     *
     * @var WindowPage<Link>|null
     */
    public ?WindowPage $links = null;

    public function __construct(
        private readonly LinkRepository $linkRepository,
        private readonly LinkFacetOptions $facetOptions,
    ) {}

    public function resetPage(): void
    {
        $this->page = null;
    }

    public function getQuery(): SearchQuery
    {
        return SearchQuery::fromString($this->q);
    }

    public function getFilter(): LinkFilter
    {
        return new LinkFilter(
            $this->getQuery(),
            $this->team,
            $this->category,
            $this->type,
            true === $this->unclassified,
            $this->family,
        );
    }

    public function isFiltered(): bool
    {
        return (
            null !== $this->team
            || null !== $this->category
            || null !== $this->type
            || null !== $this->family
            || true === $this->unclassified
            || !$this->getQuery()->isEmpty()
        );
    }

    /** @return WindowPage<Link> */
    public function getResults(): WindowPage
    {
        return $this->links ??= $this->linkRepository->findFiltered($this->getFilter(), $this->page ?? 1);
    }

    /** @return Facets */
    public function getFacets(): array
    {
        return $this->facetOptions->build($this->getFilter());
    }
}
