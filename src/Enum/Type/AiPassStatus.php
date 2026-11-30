<?php

declare(strict_types=1);

namespace App\Enum\Type;

enum AiPassStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'En attente',
            self::Running => 'En cours',
            self::Completed => 'Terminé',
            self::Failed => 'En échec',
            self::Skipped => 'Ignoré',
        };
    }
}
