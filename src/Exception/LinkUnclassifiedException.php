<?php

declare(strict_types=1);

namespace App\Exception;

final class LinkUnclassifiedException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Ce lien n\'est pas encore classé : il sera annoncé à son premier classement.');
    }
}
