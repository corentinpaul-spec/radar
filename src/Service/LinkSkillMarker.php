<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\AiPass;
use App\Entity\Link;
use App\Enum\Type\AiPassEntryType;
use App\Enum\Type\SkillOrigin;
use App\Repository\LinkRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Famille « skill » d'un lien : un membre tranche à tout moment, l'IA ne touche jamais à ce qu'un membre a tranché.
 * Le lien est relu sous son verrou, pour qu'une décision prise entre-temps ne soit pas écrasée.
 */
final readonly class LinkSkillMarker
{
    public function __construct(
        private LinkRepository $linkRepository,
        private EntityManagerInterface $entityManager,
        private LinkLocks $locks,
        private AiPassJournal $journal,
    ) {}

    public function markByMember(Link $link, bool $skill): void
    {
        $lock = $this->locks->acquire($link);
        try {
            $this->entityManager->refresh($link);
            $link->markSkill($skill, SkillOrigin::Member);
            $this->linkRepository->save($link);
        } finally {
            $lock->release();
        }
    }

    /**
     * Seuls un marquage et la correction d'un marquage de l'IA vont au journal : un « non » au premier examen est muet,
     * sinon le rattrapage de la base noierait le journal.
     *
     * @return bool `true` si le lien a été modifié
     */
    public function markByAi(AiPass $pass, Link $link, bool $skill): bool
    {
        AiPassJournal::assertRunning($pass);
        $label = AiLinkCurator::label($link);
        $lock = $this->locks->acquire($link);
        try {
            $this->entityManager->refresh($link);
            $origin = $link->getSkillOrigin();
            if (SkillOrigin::Member === $origin) {
                $this->journal->record(
                    $pass,
                    AiPassEntryType::Skipped,
                    $label,
                    'Un membre a tranché si ce lien est une skill : il a la priorité.',
                );

                return false;
            }

            $wasSkill = $link->isSkill();
            $link->markSkill($skill, SkillOrigin::Ai);
            if (null !== $origin && $link->isSkill() === $wasSkill) {
                return false;
            }

            $this->linkRepository->save($link);
        } finally {
            $lock->release();
        }

        $entry = match (true) {
            $link->isSkill() => AiPassEntryType::SkillMarked,
            $wasSkill => AiPassEntryType::SkillUnmarked,
            default => null,
        };
        if (null !== $entry) {
            $this->journal->record($pass, $entry, $label, null);
        }

        return true;
    }
}
