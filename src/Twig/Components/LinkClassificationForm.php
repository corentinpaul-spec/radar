<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Link;
use App\Form\LinkClassificationType;
use App\Form\Model\LinkClassification;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/** Formulaire « Classer » d'un lien à classer ; la soumission reste un POST classique vers `LinkController`. */
#[AsLiveComponent]
final class LinkClassificationForm extends AbstractController
{
    use DefaultActionTrait;
    use CategoryPickerTrait;

    #[LiveProp]
    public ?Link $link = null;

    #[\Override]
    protected function instantiateForm(): FormInterface
    {
        return $this->createForm(LinkClassificationType::class, new LinkClassification());
    }
}
