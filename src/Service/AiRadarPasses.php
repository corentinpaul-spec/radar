<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\AiPass;
use App\Enum\Type\AiPassStatus;
use App\Enum\Type\AiPassTrigger;
use App\Repository\AiPassRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\LockInterface;

/**
 * Passages de Radar, un seul à la fois : verrou `ai-pass` (flock partagé par le web et le worker), file des passages
 * demandés par l'admin, et reprise des passages laissés ouverts par un worker arrêté.
 */
final readonly class AiRadarPasses
{
    public const string ALREADY_RUNNING = 'Un passage est déjà en cours.';

    public function __construct(
        private LockFactory $lockFactory,
        private AiPassRepository $passRepository,
        private AiPassJournal $journal,
        private ClockInterface $clock,
    ) {}

    public function lock(): LockInterface
    {
        return $this->lockFactory->createLock('ai-pass');
    }

    /** Un passage de Radar tourne, ou attend son tour dans la file : un lancement serait refusé. */
    public function isBusy(): bool
    {
        $lock = $this->lock();
        if (!$lock->acquire()) {
            return true;
        }

        $lock->release();

        return $this->hasQueued();
    }

    /** Passage demandé par l'admin, mis en file : le bouton reste indisponible jusqu'à son exécution. */
    public function queue(AiPassTrigger $trigger): AiPass
    {
        $pass = new AiPass($trigger, $this->clock->now(), AiPassStatus::Queued);
        $this->passRepository->save($pass);

        return $pass;
    }

    /**
     * Ouvre un passage de Radar, à appeler sous le verrou `ai-pass`. Le tenir prouve qu'aucun autre passage de Radar
     * ne tourne : un passage encore « en cours » a été tué (déploiement, worker arrêté) et se clôt en échec, comme un
     * passage en attente dont le message n'est jamais arrivé.
     *
     * @param int|null $queuedId passage mis en file par l'admin, `null` pour un passage planifié
     *
     * @return AiPass|null `null` si le passage demandé n'est plus en attente
     */
    public function open(AiPassTrigger $trigger, ?int $queuedId): ?AiPass
    {
        $now = $this->clock->now();
        $opened = null;
        foreach ($this->passRepository->findOpenRadarPasses() as $open) {
            if ($open->getId() === $queuedId && $open->isQueued()) {
                $opened = $open;

                continue;
            }

            if ($open->isRunning() || $open->isInterrupted($now)) {
                $this->journal->fail(
                    $open,
                    $open->isRunning() ? 'Passage interrompu : il ne tournait plus.' : 'Passage jamais commencé.',
                );
            }
        }

        if (null === $queuedId) {
            return $this->journal->start($trigger);
        }

        $opened?->begin($now);
        if (null !== $opened) {
            $this->passRepository->save($opened);
        }

        return $opened;
    }

    /**
     * Passage refusé parce qu'un autre est en cours : il reste visible au journal.
     *
     * @param int|null $queuedId passage mis en file par l'admin, sinon un passage est créé pour l'occasion
     */
    public function skip(AiPassTrigger $trigger, string $reason, ?int $queuedId = null): AiPass
    {
        $now = $this->clock->now();
        $queued = null === $queuedId ? null : $this->passRepository->find($queuedId);
        $pass = null !== $queued && $queued->isQueued() ? $queued : new AiPass($trigger, $now, AiPassStatus::Running);
        $pass->skip($reason, $now);
        $this->passRepository->save($pass);

        return $pass;
    }

    /** Un passage demandé par l'admin attend son tour dans la file. */
    private function hasQueued(): bool
    {
        $now = $this->clock->now();
        foreach ($this->passRepository->findOpenRadarPasses() as $open) {
            if ($open->isQueued() && !$open->isInterrupted($now)) {
                return true;
            }
        }

        return false;
    }
}
