<?php

declare(strict_types=1);

namespace App\Enum\Type;

/** D'où vient la description d'un lien. Seule `Page` est produite aujourd'hui ; les deux autres attendent leur story. */
enum DescriptionOrigin: string
{
    case Page = 'page';
    case Ai = 'ai';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Page => 'Page',
            self::Ai => 'IA',
            self::Manual => 'Saisie à la main',
        };
    }
}
