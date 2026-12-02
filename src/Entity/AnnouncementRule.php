<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Type\AnnouncementTarget;
use App\Repository\AnnouncementRuleRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une cible de routage pointe vers un channel. Sans règle, la cible suit le channel par défaut (règle `general`, posée à
 * la déclaration du premier channel).
 */
#[ORM\Entity(repositoryClass: AnnouncementRuleRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_ANNOUNCEMENT_RULE_TARGET', fields: ['target'])]
class AnnouncementRule
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, enumType: AnnouncementTarget::class)]
    private AnnouncementTarget $target;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'channel_id', nullable: false, onDelete: 'RESTRICT')]
    private AnnouncementChannel $channel;

    public function __construct(AnnouncementTarget $target, AnnouncementChannel $channel)
    {
        $this->target = $target;
        $this->channel = $channel;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTarget(): AnnouncementTarget
    {
        return $this->target;
    }

    public function getChannel(): AnnouncementChannel
    {
        return $this->channel;
    }

    public function pointTo(AnnouncementChannel $channel): void
    {
        $this->channel = $channel;
    }
}
