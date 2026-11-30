<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\AiPass;
use App\Enum\Type\AiPassEntryType;
use App\Enum\Type\AiPassTrigger;
use App\Repository\AiPassRepository;
use Psr\Clock\ClockInterface;

/** Ouverture, clôture et journal des passages de l'IA, enregistrés à chaque opération. */
final readonly class AiPassJournal
{
    public function __construct(
        private AiPassRepository $passRepository,
        private ClockInterface $clock,
    ) {}

    public function start(AiPassTrigger $trigger): AiPass
    {
        $pass = new AiPass($trigger, $this->clock->now());
        $this->passRepository->save($pass);

        return $pass;
    }

    public function finish(AiPass $pass): void
    {
        self::assertRunning($pass);
        $pass->complete($this->clock->now());
        $this->passRepository->save($pass);
    }

    public function fail(AiPass $pass, string $reason): void
    {
        self::assertOpen($pass);
        $pass->fail($reason, $this->clock->now());
        $this->passRepository->save($pass);
    }

    public function record(AiPass $pass, AiPassEntryType $type, string $label, ?string $detail): void
    {
        self::assertRunning($pass);
        $pass->record($type, $label, $detail, $this->clock->now());
        $this->passRepository->save($pass);
    }

    private static function assertOpen(AiPass $pass): void
    {
        if (!$pass->isRunning() && !$pass->isQueued()) {
            throw new \LogicException('Le passage est clos.');
        }
    }

    public static function assertRunning(AiPass $pass): void
    {
        if (!$pass->isRunning()) {
            throw new \LogicException('Le passage est clos : il n\'accepte plus d\'opération.');
        }
    }
}
