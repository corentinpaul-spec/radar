<?php

declare(strict_types=1);

namespace App\Tests;

use App\Enum\Type\AiPassTrigger;
use App\Message\FetchSources;
use App\Message\RunAiPass;
use App\Schedule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\RecurringMessage;

final class ScheduleTest extends TestCase
{
    public function testSourcesAreFetchedEveryHour(): void
    {
        $message = $this->recurring(FetchSources::class);

        self::assertSame('every 1 hour', (string) $message->getTrigger());
    }

    public function testAiPassRunsAtElevenAndFourOnWeekdaysInParis(): void
    {
        $message = $this->recurring(RunAiPass::class);
        $run = iterator_to_array($message->getMessages($this->context($message)))[0] ?? null;
        self::assertInstanceOf(RunAiPass::class, $run);
        self::assertSame(AiPassTrigger::Scheduled, $run->trigger);

        $paris = new \DateTimeZone('Europe/Paris');
        $trigger = $message->getTrigger();
        // Vendredi 27 novembre 2026, 9 h à Paris : 11 h, 16 h, puis le lundi suivant à 11 h.
        $friday = $trigger->getNextRunDate(new \DateTimeImmutable('2026-11-27 09:00', $paris));
        self::assertEquals(new \DateTimeImmutable('2026-11-27 11:00', $paris), $friday);
        $afternoon = $trigger->getNextRunDate($friday ?? self::fail('Aucune échéance le vendredi.'));
        self::assertEquals(new \DateTimeImmutable('2026-11-27 16:00', $paris), $afternoon);
        self::assertEquals(
            new \DateTimeImmutable('2026-11-30 11:00', $paris),
            $trigger->getNextRunDate($afternoon ?? self::fail('Aucune échéance l\'après-midi.')),
        );
    }

    /** @param class-string $class */
    private function recurring(string $class): RecurringMessage
    {
        $messages = new Schedule(new ArrayAdapter())->getSchedule()->getRecurringMessages();
        self::assertCount(2, $messages);
        foreach ($messages as $message) {
            foreach ($message->getMessages($this->context($message)) as $generated) {
                if ($generated instanceof $class) {
                    return $message;
                }
            }
        }

        self::fail(sprintf('Aucune échéance planifiée pour %s.', $class));
    }

    private function context(RecurringMessage $message): MessageContext
    {
        return new MessageContext('default', 'id', $message->getTrigger(), new \DateTimeImmutable());
    }
}
