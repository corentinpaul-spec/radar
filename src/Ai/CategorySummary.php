<?php

declare(strict_types=1);

namespace App\Ai;

/** Catégorie telle que la mise en cohérence la voit : son nom, son poids et quelques titres de ses liens. */
final readonly class CategorySummary
{
    /** @param list<string> $sampleTitles */
    public function __construct(
        public int $id,
        public string $name,
        public int $linkCount,
        public array $sampleTitles,
    ) {}
}
