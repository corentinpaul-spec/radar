<?php

declare(strict_types=1);

namespace App\Ai;

final class CategoryMerge
{
    /** Identifiant de la catégorie absorbée, qui disparaît. */
    public int $absorbedId = 0;

    /** Identifiant de la catégorie cible, qui reçoit les liens. */
    public int $targetId = 0;
}
