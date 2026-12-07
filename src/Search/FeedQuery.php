<?php

declare(strict_types=1);

namespace App\Search;

use App\Entity\Category;
use App\Enum\Type\FeedType;
use App\Enum\Type\LinkFamily;
use App\Enum\Type\LinkSort;
use App\Enum\Type\Team;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Paramètres d'URL du fil et de la page d'une catégorie ; une valeur inconnue donne un 404 (`#[MapQueryString]`).
 * Les filtres prennent plusieurs valeurs (`type[]=youtube&type[]=article`).
 */
final class FeedQuery
{
    public string $q = '';

    #[Assert\Positive]
    public int $page = 1;

    /** @var list<Team> */
    public array $team = [];

    /** @var list<int|string> identifiants des catégories choisies sur le fil, tels que lus dans l'adresse ; la page d'une catégorie a la sienne dans la route */
    #[SerializedName('categorie')]
    public array $categories = [];

    /** @var list<FeedType> */
    public array $type = [];

    #[SerializedName('a-classer')]
    public bool $unclassified = false;

    /** @var list<LinkFamily> vide : `LinkFamily::byDefault()` */
    #[SerializedName('famille')]
    public array $family = [];

    /** `null` plutôt que `recent` : le composant garde le tri par défaut hors de l'URL. */
    #[SerializedName('tri')]
    public ?LinkSort $sort = null;

    /** @param list<Category> $categories */
    public function filter(array $categories): LinkFilter
    {
        return new LinkFilter(
            SearchQuery::fromString($this->q),
            $this->team,
            $categories,
            $this->type,
            $this->unclassified,
            [] === $this->family ? LinkFamily::byDefault() : $this->family,
            $this->sort ?? LinkSort::Recent,
        );
    }
}
