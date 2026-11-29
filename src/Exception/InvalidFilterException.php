<?php

declare(strict_types=1);

namespace App\Exception;

final class InvalidFilterException extends \InvalidArgumentException
{
    public function __construct(string $value)
    {
        parent::__construct(sprintf('Valeur de filtre inconnue : « %s ».', $value));
    }
}
