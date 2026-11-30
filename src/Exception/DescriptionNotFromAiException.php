<?php

declare(strict_types=1);

namespace App\Exception;

final class DescriptionNotFromAiException extends \DomainException
{
    public function __construct()
    {
        parent::__construct(
            'La description ne vient pas de l\'IA : celle de la page ou d\'un membre ne se réécrit pas.',
        );
    }
}
