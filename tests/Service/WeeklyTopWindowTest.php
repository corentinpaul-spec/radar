<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\WeeklyTopWindow;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** La semaine couverte va du lundi 0 h au lundi suivant 0 h, heure de Paris, même autour d'un changement d'heure. */
final class WeeklyTopWindowTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> */
    public static function mondays(): iterable
    {
        yield 'lundi 10 h' => ['2026-12-07 10:00 Europe/Paris', '2026-11-30 00:00 +01:00', '2026-12-07 00:00 +01:00'];
        yield 'heure UTC' => ['2026-12-07 09:00 UTC', '2026-11-30 00:00 +01:00', '2026-12-07 00:00 +01:00'];
        yield 'passage à l\'heure d\'été' => [
            '2026-03-30 10:00 Europe/Paris',
            '2026-03-23 00:00 +01:00',
            '2026-03-30 00:00 +02:00',
        ];
        yield 'passage à l\'heure d\'hiver' => [
            '2026-10-26 10:00 Europe/Paris',
            '2026-10-19 00:00 +02:00',
            '2026-10-26 00:00 +01:00',
        ];
        yield 'rattrapage un dimanche' => [
            '2026-12-13 23:00 Europe/Paris',
            '2026-11-30 00:00 +01:00',
            '2026-12-07 00:00 +01:00',
        ];
    }

    #[DataProvider('mondays')]
    public function testCoversThePreviousWeekInParis(string $now, string $start, string $end): void
    {
        $week = WeeklyTopWindow::before(new \DateTimeImmutable($now));

        self::assertSame($start, $week->start->format('Y-m-d H:i P'));
        self::assertSame($end, $week->end->format('Y-m-d H:i P'));
    }
}
