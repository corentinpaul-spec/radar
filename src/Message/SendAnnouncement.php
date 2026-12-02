<?php

declare(strict_types=1);

namespace App\Message;

use Symfony\Component\Notifier\Message\ChatMessage;

/** Le channel est choisi à la mise en file : un changement de routage ne détourne pas une annonce déjà décidée. */
final readonly class SendAnnouncement
{
    public function __construct(
        public int $channelId,
        public ChatMessage $message,
    ) {}
}
