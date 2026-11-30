<?php

declare(strict_types=1);

namespace App\Message;

use App\Enum\Type\AiPassTrigger;

final readonly class RunAiPass
{
    public function __construct(
        public AiPassTrigger $trigger,
        /** Passage déjà mis en file par l'admin, `null` pour un passage planifié. */
        public ?int $queuedPassId = null,
    ) {}
}
