<?php

declare(strict_types=1);

namespace App\Enum\Type;

/** Qui a lancé un passage de l'IA. */
enum AiPassTrigger: string
{
    case Scheduled = 'scheduled';
    case Manual = 'manual';
    case Mcp = 'mcp';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Planifié',
            self::Manual => 'Manuel',
            self::Mcp => 'Claude Code',
        };
    }
}
