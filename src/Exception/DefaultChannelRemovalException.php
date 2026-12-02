<?php

declare(strict_types=1);

namespace App\Exception;

final class DefaultChannelRemovalException extends \DomainException
{
    public function __construct(string $name)
    {
        parent::__construct(sprintf(
            'Le channel par défaut « %s » ne peut pas être supprimé : modifiez-le pour changer son nom ou son adresse.',
            $name,
        ));
    }
}
