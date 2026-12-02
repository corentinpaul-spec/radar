<?php

declare(strict_types=1);

namespace App\Exception;

use App\Enum\Type\AnnouncementTarget;

final class ChannelInUseException extends \DomainException
{
    /** @param non-empty-list<AnnouncementTarget> $targets */
    public function __construct(string $name, array $targets)
    {
        parent::__construct(sprintf(
            'Le channel « %s » sert encore au routage (%s) : retirez-le d\'abord du routage.',
            $name,
            implode(', ', array_map(static fn(AnnouncementTarget $target): string => $target->label(), $targets)),
        ));
    }
}
