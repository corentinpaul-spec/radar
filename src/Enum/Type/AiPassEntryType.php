<?php

declare(strict_types=1);

namespace App\Enum\Type;

/** Nature d'une opération inscrite au journal d'un passage de l'IA. */
enum AiPassEntryType: string
{
    case Classified = 'classified';
    case Described = 'described';
    case Reclassified = 'reclassified';
    case Redescribed = 'redescribed';
    case CategoryCreated = 'category_created';
    case CategoryRenamed = 'category_renamed';
    case CategoriesMerged = 'categories_merged';
    case CategoryDeleted = 'category_deleted';
    case SkillMarked = 'skill_marked';
    case SkillUnmarked = 'skill_unmarked';
    case Failure = 'failure';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Classified => 'Lien classé',
            self::Described => 'Lien décrit',
            self::Reclassified => 'Lien reclassé',
            self::Redescribed => 'Description réécrite',
            self::CategoryCreated => 'Catégorie créée',
            self::CategoryRenamed => 'Catégorie renommée',
            self::CategoriesMerged => 'Catégories fusionnées',
            self::CategoryDeleted => 'Catégorie supprimée',
            self::SkillMarked => 'Skill repérée',
            self::SkillUnmarked => 'Skill retirée',
            self::Failure => 'Échec',
            self::Skipped => 'Ignoré',
        };
    }
}
