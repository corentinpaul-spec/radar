<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\AnnouncementChannel;
use App\Entity\Link;
use App\Exception\NoAnnouncementChannelException;
use App\Message\SendAnnouncement;
use App\Service\Preview\LinkBannerStore;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Annonce d'un nouveau lien dans le channel que lui donne le routage : une seule fois, jamais pour un lien
 * repris (R5). Un lien partagé depuis l'iPhone arrive sans catégorie : il n'est annoncé qu'à son premier classement.
 * Sans channel, le lien n'est pas annoncé et le reste.
 */
final readonly class LinkAnnouncer
{
    public function __construct(
        private AnnouncementRouter $router,
        private MessageBusInterface $bus,
        private LinkAnnouncementCard $card,
        private ClockInterface $clock,
        private LinkBannerStore $bannerStore,
    ) {}

    /** Le marquage est enregistré au flush de l'appelant, avec l'aperçu. */
    public function announce(Link $link): void
    {
        if ($link->isSeeded() || null !== $link->getAnnouncedAt() || $link->isUnclassified()) {
            return;
        }

        $channel = $this->router->channelFor($link);
        if (null !== $channel) {
            $this->send($link, $channel);
        }
    }

    /**
     * Annonce décidée par un admin, sans les gardes de l'annonce automatique. Enregistrée au flush de l'appelant.
     *
     * @throws NoAnnouncementChannelException
     */
    public function reannounce(Link $link): void
    {
        $this->send($link, $this->router->channelFor($link) ?? throw new NoAnnouncementChannelException());
    }

    /** Retire ce qu'une annonce a rendu public. */
    public function forget(Link $link): void
    {
        $this->bannerStore->remove($link);
    }

    private function send(Link $link, AnnouncementChannel $channel): void
    {
        $this->bus->dispatch(new SendAnnouncement((int) $channel->getId(), $this->card->message($link)));
        $link->markAnnounced($this->clock->now());
    }
}
