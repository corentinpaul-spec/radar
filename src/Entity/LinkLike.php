<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\LinkLikeRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * « J'aime » d'un membre sur un lien, anonyme à l'affichage : seuls le compteur du lien et l'état du membre connecté
 * sont montrés.
 */
#[ORM\Entity(repositoryClass: LinkLikeRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_LINK_LIKE_LINK_USER', fields: ['link', 'likedBy'])]
class LinkLike
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'link_id', nullable: false, onDelete: 'CASCADE')]
    private Link $link;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'liked_by_id', nullable: false, onDelete: 'CASCADE')]
    private User $likedBy;

    #[ORM\Column(name: 'liked_at')]
    private \DateTimeImmutable $likedAt;

    public function __construct(Link $link, User $likedBy, \DateTimeImmutable $likedAt)
    {
        $this->link = $link;
        $this->likedBy = $likedBy;
        $this->likedAt = $likedAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLink(): Link
    {
        return $this->link;
    }

    public function getLikedBy(): User
    {
        return $this->likedBy;
    }

    public function getLikedAt(): \DateTimeImmutable
    {
        return $this->likedAt;
    }
}
