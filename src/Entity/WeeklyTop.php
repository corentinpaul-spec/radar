<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\WeeklyTopRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Semaine dont le top a été envoyé. L'unicité de `weekStart` empêche un second envoi : l'état du scheduler vit dans un
 * cache perdu à chaque déploiement.
 */
#[ORM\Entity(repositoryClass: WeeklyTopRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_WEEKLY_TOP_WEEK', fields: ['weekStart'])]
class WeeklyTop
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Lundi de la semaine couverte, heure de Paris. */
    #[ORM\Column(name: 'week_start', type: 'date_immutable')]
    private \DateTimeImmutable $weekStart;

    #[ORM\Column(name: 'sent_at')]
    private \DateTimeImmutable $sentAt;

    #[ORM\Column(name: 'link_count')]
    private int $linkCount;

    public function __construct(\DateTimeImmutable $weekStart, \DateTimeImmutable $sentAt, int $linkCount)
    {
        $this->weekStart = $weekStart;
        $this->sentAt = $sentAt;
        $this->linkCount = $linkCount;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWeekStart(): \DateTimeImmutable
    {
        return $this->weekStart;
    }

    public function getSentAt(): \DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function getLinkCount(): int
    {
        return $this->linkCount;
    }
}
