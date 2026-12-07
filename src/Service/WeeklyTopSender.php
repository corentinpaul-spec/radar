<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\Type\AnnouncementTarget;
use App\Message\SendAnnouncement;
use App\Repository\AnnouncementRuleRepository;
use App\Repository\WeeklyTopRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Top hebdo : les liens de la semaine précédente les plus aimés, envoyés au channel de la règle `WeeklyTop`. Sans
 * règle, le top est désactivé ; sans vote, rien ne part. La semaine est réservée dans le journal avant la mise en
 * file : un worker relancé ne l'envoie pas deux fois.
 */
final readonly class WeeklyTopSender
{
    public const int SIZE = 5;

    public function __construct(
        private AnnouncementRuleRepository $ruleRepository,
        private WeeklyTopRepository $weeklyTopRepository,
        private WeeklyTopCard $card,
        private MessageBusInterface $bus,
        private ClockInterface $clock,
    ) {}

    public function send(): void
    {
        $channel = $this->ruleRepository->findChannelFor(AnnouncementTarget::WeeklyTop);
        if (null === $channel) {
            return;
        }

        $now = $this->clock->now();
        $week = WeeklyTopWindow::before($now);
        $links = $this->weeklyTopRepository->findTopLinks($week->start, $week->end, self::SIZE);
        if ([] === $links || !$this->weeklyTopRepository->reserve($week->start, $now, \count($links))) {
            return;
        }

        $this->bus->dispatch(new SendAnnouncement((int) $channel->getId(), $this->card->message($week, $links)));
    }
}
