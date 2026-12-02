<?php

declare(strict_types=1);

namespace App\Exception;

final class ChannelTestFailedException extends \RuntimeException
{
    public function __construct(string $name, \Throwable $previous)
    {
        parent::__construct(
            sprintf('Échec du test de « %s » : %s', $name, $previous->getMessage()),
            previous: $previous,
        );
    }
}
