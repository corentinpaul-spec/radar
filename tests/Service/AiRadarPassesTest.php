<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\Type\AiPassStatus;
use App\Enum\Type\AiPassTrigger;
use App\Repository\AiPassRepository;
use App\Service\AiPassRunner;
use App\Service\AiRadarPasses;
use App\Tests\Ai\FakeLinkAdvisor;

/** Un passage de Radar à la fois : verrou, file des passages manuels, reprise d'un passage laissé ouvert. */
final class AiRadarPassesTest extends AiTestCase
{
    public function testAPassWhileAnotherHoldsTheLockIsSkippedAndJournaled(): void
    {
        $lock = $this->service(AiRadarPasses::class)->lock();
        $lock->acquire();
        try {
            self::assertNull($this->runner()->run(AiPassTrigger::Scheduled));
        } finally {
            $lock->release();
        }

        self::assertSame([], $this->service(FakeLinkAdvisor::class)->calls);
        $skipped = $this->service(AiPassRepository::class)->findLatest(1)[0] ?? self::fail('Aucun passage.');
        self::assertSame(AiPassStatus::Skipped, $skipped->getStatus());
    }

    public function testAPassLeftRunningByAStoppedWorkerIsClosedRightAway(): void
    {
        $dead = $this->pass(AiPassTrigger::Manual);

        $pass = $this->runner()->run(AiPassTrigger::Scheduled);

        self::assertNotNull($pass);
        self::assertSame(AiPassStatus::Completed, $pass->getStatus());
        self::assertSame(AiPassStatus::Failed, $dead->getStatus());
    }

    public function testAQueuedManualPassIsTheOneThatRuns(): void
    {
        $queued = $this->service(AiRadarPasses::class)->queue(AiPassTrigger::Manual);
        self::assertTrue($this->service(AiRadarPasses::class)->isBusy());

        $pass = $this->runner()->run(AiPassTrigger::Manual, $queued->getId());

        self::assertSame($queued, $pass);
        self::assertSame(AiPassStatus::Completed, $queued->getStatus());
        self::assertFalse($this->service(AiRadarPasses::class)->isBusy());
    }

    public function testAQueuedPassSkippedWhileAnotherRunsKeepsItsJournalEntry(): void
    {
        $queued = $this->service(AiRadarPasses::class)->queue(AiPassTrigger::Manual);
        $lock = $this->service(AiRadarPasses::class)->lock();
        $lock->acquire();
        try {
            $this->runner()->run(AiPassTrigger::Manual, $queued->getId());
        } finally {
            $lock->release();
        }

        self::assertSame(AiPassStatus::Skipped, $queued->getStatus());
    }

    private function runner(): AiPassRunner
    {
        return $this->service(AiPassRunner::class);
    }
}
