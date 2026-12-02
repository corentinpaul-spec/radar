<?php

declare(strict_types=1);

namespace App\Enum\Type;

/** Ce qu'une règle de routage des annonces vise : le channel par défaut, les flux RSS, ou un type de source. */
enum AnnouncementTarget: string
{
    case General = 'general';
    case Rss = 'rss';
    case GitHub = 'github';
    case YouTube = 'youtube';
    case X = 'x';
    case Image = 'image';
    case Article = 'article';

    /** @return list<self> cibles réglables dans le routage : toutes sauf le défaut, fixé à la déclaration du premier channel */
    public static function routable(): array
    {
        return array_values(array_filter(self::cases(), static fn(self $target): bool => self::General !== $target));
    }

    public static function fromSourceType(SourceType $type): self
    {
        return self::from($type->value);
    }

    public function label(): string
    {
        return match ($this) {
            self::General => 'Channel par défaut',
            self::Rss => 'Flux RSS',
            default => SourceType::from($this->value)->label(),
        };
    }
}
