<?php

declare(strict_types=1);

namespace App\Ai;

use App\Service\AiLinkProposal;
use Symfony\Component\Validator\Constraints as Assert;

final class CategoryRename
{
    /** Identifiant de la catégorie à renommer. */
    public int $categoryId = 0;

    /** Nouveau nom, formulé comme un besoin à résoudre. */
    #[Assert\NotBlank]
    #[Assert\Length(max: AiLinkProposal::CATEGORY_NAME_MAX_LENGTH)]
    public string $name = '';
}
