<?php

declare(strict_types=1);

namespace App\Exception;

final class DuplicateChannelNameException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Un channel porte déjà ce nom.');
    }
}
