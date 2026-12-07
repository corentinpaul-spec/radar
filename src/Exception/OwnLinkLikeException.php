<?php

declare(strict_types=1);

namespace App\Exception;

final class OwnLinkLikeException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Vous ne pouvez pas aimer un lien que vous avez partagé.');
    }
}
