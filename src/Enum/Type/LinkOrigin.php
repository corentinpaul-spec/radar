<?php

declare(strict_types=1);

namespace App\Enum\Type;

enum LinkOrigin: string
{
    case Member = 'membre';
    case Followed = 'source';
    case Seeded = 'reprise';

    public function label(): string
    {
        return match ($this) {
            self::Member => 'Membre',
            self::Followed => 'Source suivie',
            self::Seeded => 'Reprise de l\'historique',
        };
    }
}
