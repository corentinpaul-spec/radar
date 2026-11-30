<?php

declare(strict_types=1);

namespace App\Search;

use App\Entity\Category;
use App\Enum\Type\FeedType;
use App\Enum\Type\LinkFamily;
use App\Enum\Type\Team;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

/** Paramètres d'URL du fil et de la page d'une catégorie ; une valeur inconnue donne un 404 (`#[MapQueryString]`). */
final class FeedQuery
{
    public string $q = '';

    #[Assert\Positive]
    public int $page = 1;

    public ?Team $team = null;

    public ?FeedType $type = null;

    #[SerializedName('a-classer')]
    public bool $unclassified = false;

    #[SerializedName('famille')]
    public ?LinkFamily $family = null;

    public function filter(?Category $category = null): LinkFilter
    {
        return new LinkFilter(
            SearchQuery::fromString($this->q),
            $this->team,
            $category,
            $this->type,
            $this->unclassified,
            $this->family,
        );
    }
}
