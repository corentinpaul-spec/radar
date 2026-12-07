<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Semaine couverte par le top : du lundi 0 h au lundi suivant 0 h, heure de Paris. Les dates des liens sont stockées
 * dans le fuseau de l'application (Europe/Paris, `php.ini`) : la fenêtre se compare telle quelle.
 */
final readonly class WeeklyTopWindow
{
    private function __construct(
        /** Lundi 0 h, inclus. */
        public \DateTimeImmutable $start,
        /** Lundi suivant 0 h, exclu. */
        public \DateTimeImmutable $end,
    ) {}

    /** Semaine complète qui précède `$now` : un lundi à 10 h, c'est la semaine finie la nuit dernière. */
    public static function before(\DateTimeImmutable $now): self
    {
        $end = $now
            ->setTimezone(new \DateTimeZone('Europe/Paris'))
            ->modify('monday this week')
            ->setTime(hour: 0, minute: 0);

        return new self($end->modify('-1 week'), $end);
    }
}
