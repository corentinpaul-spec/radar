<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AnnouncementChannelRepository;
use App\Service\GoogleChatWebhook;
use Doctrine\ORM\Mapping as ORM;

/** Channel d'annonce : un espace Google Chat où partent des annonces. Son adresse de webhook permet de poster au nom de Radar : jamais affichée. */
#[ORM\Entity(repositoryClass: AnnouncementChannelRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_ANNOUNCEMENT_CHANNEL_NAME', fields: ['name'])]
class AnnouncementChannel
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $name;

    #[ORM\Column(name: 'webhook_url', length: 2048)]
    private string $webhookUrl;

    #[ORM\Column(name: 'created_at')]
    private \DateTimeImmutable $createdAt;

    public function __construct(string $name, GoogleChatWebhook $webhook, \DateTimeImmutable $createdAt)
    {
        $this->name = $name;
        $this->webhookUrl = $webhook->url();
        $this->createdAt = $createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function rename(string $name): void
    {
        $this->name = $name;
    }

    public function getWebhook(): GoogleChatWebhook
    {
        return GoogleChatWebhook::fromUrl($this->webhookUrl);
    }

    public function replaceWebhook(GoogleChatWebhook $webhook): void
    {
        $this->webhookUrl = $webhook->url();
    }

    /** Ce qui s'affiche de l'adresse : l'espace Google, sans la clé ni le jeton. */
    public function getGoogleSpace(): string
    {
        return 'spaces/' . $this->getWebhook()->space;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
