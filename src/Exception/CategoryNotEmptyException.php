<?php

declare(strict_types=1);

namespace App\Exception;

final class CategoryNotEmptyException extends \DomainException
{
    public function __construct(int $links, int $sources)
    {
        parent::__construct(\sprintf(
            'La catégorie porte encore %d lien(s) et %d source(s) suivie(s) : une fusion convient mieux.',
            $links,
            $sources,
        ));
    }
}
