<?php

declare(strict_types=1);

namespace App\Enum\Type;

/**
 * Type d'un lien dans le filtre du fil : sa plateforme, qu'il vienne d'un membre ou d'une source suivie (la provenance relève de `LinkFamily`).
 */
enum FeedType: string
{
    case Video = 'youtube';
    case Repository = 'github';
    case Post = 'x';
    case Article = 'article';

    public function label(): string
    {
        return match ($this) {
            self::Video => 'Vidéos',
            self::Repository => 'Dépôts GitHub',
            self::Post => 'Posts X',
            self::Article => 'Articles',
        };
    }

    public function sourceType(): SourceType
    {
        return match ($this) {
            self::Video => SourceType::YouTube,
            self::Repository => SourceType::GitHub,
            self::Post => SourceType::X,
            self::Article => SourceType::Article,
        };
    }

    /** Une image n'a pas de type dans le filtre. */
    public static function fromSourceType(SourceType $sourceType): ?self
    {
        foreach (self::cases() as $type) {
            if ($type->sourceType() === $sourceType) {
                return $type;
            }
        }

        return null;
    }
}
