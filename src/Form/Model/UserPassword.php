<?php

declare(strict_types=1);

namespace App\Form\Model;

use Symfony\Component\Validator\Constraints as Assert;

class UserPassword
{
    /** Un mot de passe provisoire vit jusqu'au premier changement : assez long, et absent des fuites connues. */
    #[Assert\NotBlank]
    #[Assert\Length(min: 12, max: 4096)]
    #[Assert\NotCompromisedPassword(skipOnError: true)]
    public ?string $password = null;
}
