<?php

declare(strict_types=1);

namespace App\Exception;

final class LinkAlreadyClassifiedException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Ce lien vient d\'être classé.');
    }
}
