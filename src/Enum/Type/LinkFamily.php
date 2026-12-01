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

    /**
     * Familles du fil quand l'adresse n'en choisit aucune : tout sauf les flux RSS (une skill d'un flux reste visible).
     *
     * @return list<self>
     */
    public static function byDefault(): array
    {
        return [self::Skill, self::Other];
    }
}
