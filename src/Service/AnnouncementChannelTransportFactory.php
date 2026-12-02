<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\AnnouncementChannel;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Notifier\Transport;
use Symfony\Component\Notifier\Transport\TransportInterface;

/**
 * Les channels vivent en base, alors que les transports du Notifier sont figés à la compilation du conteneur : celui d'un
 * channel se construit à l'envoi, par la fabrique du Notifier, qui lui donne le client HTTP et le dispatcher d'événements.
 */
final readonly class AnnouncementChannelTransportFactory
{
    public function __construct(
        #[Autowire(service: 'chatter.transport_factory')]
        private Transport $factory,
    ) {}

    public function create(AnnouncementChannel $channel): TransportInterface
    {
        return $this->factory->fromString($channel->getWebhook()->dsn());
    }
}
