<?php

declare(strict_types=1);

namespace App\Enum\Type;

enum AdminLinkSort: string
{
    case Added = 'ajout';
    case Announced = 'annonce';

    public function label(): string
    {
        return match ($this) {
            self::Added => 'Date d\'ajout',
            self::Announced => 'Date d\'annonce',
        };
    }
}
