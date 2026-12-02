<?php

declare(strict_types=1);

namespace App\Form\Model;

use Symfony\Component\Validator\Constraints as Assert;

class AnnouncementChannelSubmission
{
    /** Groupe de l'ajout : l'adresse y est obligatoire ; à la modification, vide, elle est conservée. */
    public const string CREATION = 'creation';

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 100)]
    public ?string $name = null;

    #[Assert\NotBlank(groups: [self::CREATION])]
    #[Assert\Length(max: 2048)]
    public ?string $webhookUrl = null;
}
