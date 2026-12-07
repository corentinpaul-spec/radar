<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\SendWeeklyTop;
use App\Service\WeeklyTopSender;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SendWeeklyTopHandler
{
    public function __construct(
        private WeeklyTopSender $sender,
    ) {}

    public function __invoke(SendWeeklyTop $_message): void
    {
        $this->sender->send();
    }
}
