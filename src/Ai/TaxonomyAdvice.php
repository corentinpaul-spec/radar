<?php

declare(strict_types=1);

namespace App\Ai;

/** Réponse de la mise en cohérence. Sans `#[Assert\Valid]` : chaque opération se valide et s'applique seule. */
final class TaxonomyAdvice
{
    /** @var list<CategoryRename> */
    public array $renames = [];

    /** @var list<CategoryMerge> */
    public array $merges = [];
}
