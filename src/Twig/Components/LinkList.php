<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Category;
use App\Entity\Link;
use App\Enum\Type\FeedType;
use App\Enum\Type\LinkFamily;
use App\Enum\Type\Team;
use App\Repository\LinkRepository;
use App\Search\FeedSelection;
use App\Search\LinkFacetOptions;
use App\Search\LinkFilter;
use App\Search\SearchQuery;
use Doctrine\ORM\Tools\Pagination\WindowPage;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\LiveComponent\Metadata\UrlMapping;

/**
 * Liste de cartes (fil ou catégorie) filtrée en entonnoir : recherche de la topbar, équipes, catégories, familles et types,
 * chacun à plusieurs valeurs. `q`, `team`, `categorie`, `famille`, `type` et `page` restent dans l'URL ; les pastilles
 * de filtre sont des liens.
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

    /** Catégorie de la page `/categories/{id}`, hors URL. */
    #[LiveProp]
    public ?Category $category = null;

    /** @var list<Category> catégories choisies sur le fil */
    #[LiveProp(url: new UrlMapping(as: 'categorie'))]
    public array $categories = [];

    /** @var list<Team> */
    #[LiveProp(url: new UrlMapping(as: 'team'))]
    public array $teams = [];

    /** @var list<FeedType> */
    #[LiveProp(url: new UrlMapping(as: 'type'))]
    public array $types = [];

    /** @var list<LinkFamily> familles choisies dans l'URL ; vide : `LinkFamily::byDefault()` */
    #[LiveProp(url: new UrlMapping(as: 'famille'))]
    public array $families = [];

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

    /** Filtres à appliquer : ceux de l'adresse, familles par défaut comprises. */
    public function getFilter(): LinkFilter
    {
        $selection = $this->getSelection();

        return $selection->chosen->withFamilies($selection->families);
    }

    public function getSelection(): FeedSelection
    {
        return new FeedSelection(
            $this->q,
            new LinkFilter(
                $this->getQuery(),
                $this->teams,
                null === $this->category ? $this->categories : [$this->category],
                $this->types,
                true === $this->unclassified,
                $this->families,
            ),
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
