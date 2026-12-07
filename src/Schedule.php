<?php

declare(strict_types=1);

namespace App;

use App\Enum\Type\AiPassTrigger;
use App\Message\FetchSources;
use App\Message\RunAiPass;
use App\Message\SendWeeklyTop;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule as SymfonySchedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Consommé par le worker `messenger:consume scheduler_default`. L'état est gardé en cache : une échéance manquée
 * pendant un redémarrage est rattrapée une fois, sans rejouer toutes les heures perdues.
 */
#[AsSchedule]
final readonly class Schedule implements ScheduleProviderInterface
{
    /** Passage de l'IA : 11 h et 16 h, heure de Paris, du lundi au vendredi. */
    public const string AI_PASS_CRON = '0 11,16 * * 1-5';

    /** Top hebdo : le lundi à 10 h, heure de Paris, sur la semaine finie la veille. */
    public const string WEEKLY_TOP_CRON = '0 10 * * 1';

    public function __construct(
        private CacheInterface $cache,
    ) {}

    #[\Override]
    public function getSchedule(): SymfonySchedule
    {
        return new SymfonySchedule()
            ->stateful($this->cache)
            ->processOnlyLastMissedRun(true)
            ->add(
                RecurringMessage::every('1 hour', new FetchSources()),
                RecurringMessage::cron(
                    self::AI_PASS_CRON,
                    new RunAiPass(AiPassTrigger::Scheduled),
                    new \DateTimeZone('Europe/Paris'),
                ),
                RecurringMessage::cron(self::WEEKLY_TOP_CRON, new SendWeeklyTop(), new \DateTimeZone('Europe/Paris')),
            );
    }
}
