<?php

declare(strict_types=1);

namespace App\Service;

use App\Ai\AiAdvisorException;
use App\Entity\AiPass;
use App\Enum\Type\AiPassTrigger;

/**
 * Passage de Radar, un seul à la fois : classement et description des liens éligibles, puis, pour un passage
 * manuel, mise en cohérence des catégories. Toute erreur clôt le passage en échec.
 */
final readonly class AiPassRunner
{
    public function __construct(
        private AiRadarPasses $radarPasses,
        private AiPassJournal $journal,
        private AiLinkPass $linkPass,
        private AiTaxonomyPass $taxonomyPass,
    ) {}

    /**
     * @param int|null $queuedPassId passage mis en file par l'admin
     *
     * @return AiPass|null `null` si un autre passage était en cours, ou si le passage en file n'attend plus
     */
    public function run(AiPassTrigger $trigger, ?int $queuedPassId = null): ?AiPass
    {
        $lock = $this->radarPasses->lock();
        if (!$lock->acquire()) {
            $this->radarPasses->skip($trigger, AiRadarPasses::ALREADY_RUNNING, $queuedPassId);

            return null;
        }

        try {
            $pass = $this->radarPasses->open($trigger, $queuedPassId);
            if (null !== $pass) {
                $this->runPass($pass);
            }

            return $pass;
        } finally {
            $lock->release();
        }
    }

    private function runPass(AiPass $pass): void
    {
        try {
            $this->linkPass->classify($pass);
            if (AiPassTrigger::Manual === $pass->getTrigger()) {
                $this->taxonomyPass->reorganize($pass);
            }
        } catch (AiAdvisorException $exception) {
            $this->journal->fail($pass, $exception->getMessage());

            return;
        } catch (\Throwable $exception) {
            $this->journal->fail($pass, 'Erreur inattendue : ' . $exception->getMessage());

            throw $exception;
        }

        $this->journal->finish($pass);
    }
}
