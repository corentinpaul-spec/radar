<?php

declare(strict_types=1);

namespace App\Form\Model;

use Symfony\Component\Security\Core\Validator\Constraints as SecurityAssert;
use Symfony\Component\Validator\Constraints as Assert;

class AccountPassword
{
    #[SecurityAssert\UserPassword(message: 'Mot de passe actuel incorrect.')]
    public ?string $currentPassword = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 12, max: 4096)]
    #[Assert\NotCompromisedPassword(skipOnError: true)]
    public ?string $newPassword = null;
}
