<?php

declare(strict_types=1);

namespace App\Form\Model;

use App\Enum\Type\Team;
use Symfony\Component\Validator\Constraints as Assert;

class UserCreation
{
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public ?string $email = null;

    #[Assert\NotNull(message: 'Choisissez une équipe.')]
    public ?Team $team = null;

    /** Un mot de passe provisoire vit jusqu'au premier changement : assez long, et absent des fuites connues. */
    #[Assert\NotBlank]
    #[Assert\Length(min: 12, max: 4096)]
    #[Assert\NotCompromisedPassword(skipOnError: true)]
    public ?string $password = null;

    public bool $admin = false;
}
