<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\AnnouncementChannel;
use App\Entity\Link;
use App\Enum\Type\AnnouncementTarget;
use App\Repository\AnnouncementRuleRepository;

/**
 * Un seul channel par lien : celui de sa règle (flux RSS pour un article de source suivie, quel que soit son type ; sinon
 * son type de source), à défaut le channel par défaut, référent de toutes les annonces. `null` tant qu'aucun channel par
 * défaut n'est déclaré : le lien n'est pas annoncé.
 */
final readonly class AnnouncementRouter
{
    public function __construct(
        private AnnouncementRuleRepository $rules,
    ) {}

    public function channelFor(Link $link): ?AnnouncementChannel
    {
        $target = null !== $link->getSource()
            ? AnnouncementTarget::Rss
            : AnnouncementTarget::fromSourceType($link->getSourceType());

        return $this->rules->findChannelFor($target) ?? $this->rules->findChannelFor(AnnouncementTarget::General);
    }
}
