<?php

declare(strict_types=1);

namespace App\Enum\Type;

/** Nature d'un lien, indépendante de ses catégories-besoins : un lien peut être à la fois RSS et skill. */
enum LinkFamily: string
{
    case Rss = 'rss';
    case Skill = 'skill';
    case Other = 'autres';

    public function label(): string
    {
        return match ($this) {
            self::Rss => 'Flux RSS',
            self::Skill => 'Skills IA',
            self::Other => 'Autres',
        };
    }
}
