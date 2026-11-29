<?php

declare(strict_types=1);

namespace App\Form\Model;

use App\Entity\Category;
use Symfony\Component\Validator\Constraints as Assert;

/** Premier classement d'un lien partagé depuis l'app iPhone, arrivé sans catégorie. */
final class LinkClassification
{
    /** @var list<Category> */
    #[Assert\Count(
        min: 1,
        max: LinkSubmission::MAX_CATEGORIES,
        minMessage: 'Choisissez au moins une catégorie, ou créez-en une.',
        maxMessage: 'Un lien porte au plus trois catégories.',
    )]
    public array $categories = [];
}
