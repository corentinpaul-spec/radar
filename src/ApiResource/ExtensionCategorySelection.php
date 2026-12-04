<?php

declare(strict_types=1);

namespace App\ApiResource;

use App\Form\Model\LinkSubmission;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Catégories cochées dans la bulle, à ajouter au lien existant. Validées avant le Processor : une sélection vide ne
 * sert pas à lire un lien quelconque par son id, et la requête des catégories ne voit jamais plus de trois ids.
 */
final class ExtensionCategorySelection
{
    /** @var list<int> */
    #[Assert\Count(
        min: 1,
        max: LinkSubmission::MAX_CATEGORIES,
        minMessage: 'Choisissez au moins une catégorie, ou créez-en une.',
        maxMessage: 'Un lien porte au plus trois catégories.',
    )]
    #[Assert\All([new Assert\Type('int')])]
    public array $categories = [];
}
