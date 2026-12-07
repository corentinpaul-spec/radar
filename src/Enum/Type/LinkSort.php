<?php

declare(strict_types=1);

namespace App\Enum\Type;

/** Ordre du fil : chronologique par défaut, ou par nombre de « j'aime ». */
enum LinkSort: string
{
    case Recent = 'recent';
    case Liked = 'liked';

    public function label(): string
    {
        return match ($this) {
            self::Recent => 'Plus récents',
            self::Liked => 'Plus appréciés',
        };
    }
}
