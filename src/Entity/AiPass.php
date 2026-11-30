<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Type\AiPassEntryType;
use App\Enum\Type\AiPassStatus;
use App\Enum\Type\AiPassTrigger;
use App\Repository\AiPassRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Passage de l'IA et son journal. Les entrées figent leur libellé à l'écriture (titre du lien, noms de catégorie) :
 * elles restent lisibles après la suppression d'un lien ou d'une catégorie.
 *
 * @phpstan-type Entry array{type: string, label: string, detail: string|null, at: string}
 */
#[ORM\Entity(repositoryClass: AiPassRepository::class)]
#[ORM\Index(name: 'IDX_AI_PASS_STATUS_TRIGGER', fields: ['status', 'trigger'])]
class AiPass
{
    /** Un passage resté ouvert ou en attente sans activité depuis ce délai s'affiche « interrompu ». */
    private const string INTERRUPTED_AFTER = '+1 hour';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'trigger_type', length: 20, enumType: AiPassTrigger::class)]
    private AiPassTrigger $trigger;

    #[ORM\Column(length: 20, enumType: AiPassStatus::class)]
    private AiPassStatus $status;

    #[ORM\Column(name: 'started_at')]
    private \DateTimeImmutable $startedAt;

    #[ORM\Column(name: 'last_activity_at')]
    private \DateTimeImmutable $lastActivityAt;

    #[ORM\Column(name: 'finished_at', nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    /** @var list<Entry> */
    #[ORM\Column(type: 'json')]
    private array $entries = [];

    public function __construct(
        AiPassTrigger $trigger,
        \DateTimeImmutable $startedAt,
        AiPassStatus $status = AiPassStatus::Running,
    ) {
        $this->trigger = $trigger;
        $this->status = $status;
        $this->startedAt = $startedAt;
        $this->lastActivityAt = $startedAt;
        if (!\in_array($status, [AiPassStatus::Queued, AiPassStatus::Running], strict: true)) {
            $this->finishedAt = $startedAt;
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTrigger(): AiPassTrigger
    {
        return $this->trigger;
    }

    public function getStatus(): AiPassStatus
    {
        return $this->status;
    }

    public function isRunning(): bool
    {
        return AiPassStatus::Running === $this->status;
    }

    public function isQueued(): bool
    {
        return AiPassStatus::Queued === $this->status;
    }

    public function isInterrupted(\DateTimeImmutable $now): bool
    {
        return (
            ($this->isRunning() || $this->isQueued())
            && $this->lastActivityAt->modify(self::INTERRUPTED_AFTER) < $now
        );
    }

    /** Passage mis en file à la demande de l'admin, que le worker commence. */
    public function begin(\DateTimeImmutable $startedAt): void
    {
        $this->status = AiPassStatus::Running;
        $this->startedAt = $startedAt;
        $this->lastActivityAt = $startedAt;
    }

    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getLastActivityAt(): \DateTimeImmutable
    {
        return $this->lastActivityAt;
    }

    public function getFinishedAt(): ?\DateTimeImmutable
    {
        return $this->finishedAt;
    }

    /** @return list<Entry> */
    public function getEntries(): array
    {
        return $this->entries;
    }

    public function countEntries(AiPassEntryType $type): int
    {
        $count = 0;
        foreach ($this->entries as $entry) {
            $count += (int) ($type->value === $entry['type']);
        }

        return $count;
    }

    public function record(AiPassEntryType $type, string $label, ?string $detail, \DateTimeImmutable $at): void
    {
        $this->entries[] = [
            'type' => $type->value,
            'label' => $label,
            'detail' => $detail,
            'at' => $at->format(\DATE_ATOM),
        ];
        $this->lastActivityAt = $at;
    }

    public function complete(\DateTimeImmutable $finishedAt): void
    {
        $this->finish(AiPassStatus::Completed, $finishedAt);
    }

    public function fail(string $reason, \DateTimeImmutable $failedAt): void
    {
        $this->record(AiPassEntryType::Failure, 'Passage', $reason, $failedAt);
        $this->finish(AiPassStatus::Failed, $failedAt);
    }

    public function skip(string $reason, \DateTimeImmutable $skippedAt): void
    {
        $this->record(AiPassEntryType::Skipped, 'Passage', $reason, $skippedAt);
        $this->finish(AiPassStatus::Skipped, $skippedAt);
    }

    private function finish(AiPassStatus $status, \DateTimeImmutable $finishedAt): void
    {
        $this->status = $status;
        $this->finishedAt = $finishedAt;
        $this->lastActivityAt = $finishedAt;
    }
}
