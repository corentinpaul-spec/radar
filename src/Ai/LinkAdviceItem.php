<?php

declare(strict_types=1);

namespace App\Ai;

use App\Service\AiLinkProposal;
use Symfony\Component\Validator\Constraints as Assert;

/** Proposition de l'IA pour un lien. Les contraintes décrivent le schéma attendu ; `AiLinkProposal` contrôle ce qui s'applique. */
final class LinkAdviceItem
{
    /** Identifiant du lien, repris tel quel de la demande. */
    public int $linkId = 0;

    /**
     * Une à trois catégories si le lien en demande, vide sinon.
     *
     * @var list<string>
     */
    #[Assert\Count(max: 3)]
    #[Assert\All([new Assert\NotBlank(), new Assert\Length(max: AiLinkProposal::CATEGORY_NAME_MAX_LENGTH)])]
    public array $categories = [];

    /** Une phrase courte en français si le lien demande une description, null sinon. */
    #[Assert\Length(max: AiLinkProposal::DESCRIPTION_MAX_LENGTH)]
    public ?string $description = null;

    /** Si le lien demande l'examen « skill » : true s'il s'installe dans un assistant IA, false sinon ; null sinon. */
    public ?bool $skill = null;
}
