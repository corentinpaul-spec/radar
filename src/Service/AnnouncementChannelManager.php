<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\AnnouncementChannel;
use App\Entity\AnnouncementRule;
use App\Enum\Type\AnnouncementTarget;
use App\Exception\ChannelInUseException;
use App\Exception\ChannelTestFailedException;
use App\Exception\DefaultChannelRemovalException;
use App\Exception\DuplicateChannelNameException;
use App\Exception\InvalidWebhookUrlException;
use App\Form\Model\AnnouncementChannelSubmission;
use App\Repository\AnnouncementChannelRepository;
use App\Repository\AnnouncementRuleRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Notifier\Exception\ExceptionInterface;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

final readonly class AnnouncementChannelManager
{
    public function __construct(
        private AnnouncementChannelRepository $channelRepository,
        private AnnouncementRuleRepository $ruleRepository,
        private AnnouncementChannelTransportFactory $transports,
        private ClockInterface $clock,
    ) {}

    /** Référent de toutes les annonces sans règle plus précise ; `null` tant qu'aucun channel n'est déclaré. */
    public function defaultChannel(): ?AnnouncementChannel
    {
        return $this->ruleRepository->findChannelFor(AnnouncementTarget::General);
    }

    /**
     * Le premier channel déclaré devient le channel par défaut, pour toujours.
     *
     * @throws DuplicateChannelNameException
     * @throws InvalidWebhookUrlException
     */
    public function create(AnnouncementChannelSubmission $submission): AnnouncementChannel
    {
        $name = $this->availableName($submission, null);
        $channel = new AnnouncementChannel(
            $name,
            GoogleChatWebhook::fromUrl(trim((string) $submission->webhookUrl)),
            $this->clock->now(),
        );
        $first = null === $this->defaultChannel();
        $this->channelRepository->save($channel);
        if ($first) {
            $this->ruleRepository->persist(new AnnouncementRule(AnnouncementTarget::General, $channel));
            $this->ruleRepository->flush();
        }

        return $channel;
    }

    /**
     * Une adresse vide garde l'actuelle : elle n'est jamais réaffichée.
     *
     * @throws DuplicateChannelNameException
     * @throws InvalidWebhookUrlException
     */
    public function update(AnnouncementChannel $channel, AnnouncementChannelSubmission $submission): void
    {
        $name = $this->availableName($submission, $channel);
        $url = trim((string) $submission->webhookUrl);
        if ('' !== $url) {
            $channel->replaceWebhook(GoogleChatWebhook::fromUrl($url));
        }

        $channel->rename($name);
        $this->channelRepository->save($channel);
    }

    /**
     * @throws DefaultChannelRemovalException le channel par défaut se modifie, il ne se supprime pas
     * @throws ChannelInUseException          tant qu'une règle de routage y mène
     */
    public function remove(AnnouncementChannel $channel): void
    {
        if ($channel === $this->defaultChannel()) {
            throw new DefaultChannelRemovalException($channel->getName());
        }

        $targets = $this->ruleRepository->findTargetsUsing($channel);
        if ([] !== $targets) {
            throw new ChannelInUseException($channel->getName(), $targets);
        }

        $this->channelRepository->remove($channel);
    }

    /** Envoi immédiat, hors file : l'admin voit tout de suite si l'adresse fonctionne. */
    public function test(AnnouncementChannel $channel): void
    {
        try {
            $this->transports
                ->create($channel)
                ->send(new ChatMessage(sprintf(
                    'Message de test de Radar : les annonces dirigées vers « %s » arriveront ici.',
                    $channel->getName(),
                )));
        } catch (ExceptionInterface|TransportExceptionInterface $exception) {
            throw new ChannelTestFailedException($channel->getName(), $exception);
        }
    }

    /** @return array<string, ?AnnouncementChannel> channel de chaque cible réglable, indexé par sa valeur */
    public function routing(): array
    {
        $rules = $this->ruleRepository->findAllIndexedByTarget();
        $routing = [];
        foreach (AnnouncementTarget::routable() as $target) {
            $routing[$target->value] = ($rules[$target->value] ?? null)?->getChannel();
        }

        return $routing;
    }

    /**
     * Sans cible précisée, celles du routage : le channel par défaut n'en fait pas partie, il ne se change pas.
     * Les cibles non précisées ne bougent pas.
     *
     * @param array<string, ?AnnouncementChannel> $routing channel de chaque cible ; `null` retire la règle
     */
    public function route(array $routing, AnnouncementTarget ...$targets): void
    {
        $rules = $this->ruleRepository->findAllIndexedByTarget();
        foreach ([] === $targets ? AnnouncementTarget::routable() : $targets as $target) {
            $channel = $routing[$target->value] ?? null;
            $rule = $rules[$target->value] ?? null;
            match (true) {
                null === $channel && null !== $rule => $this->ruleRepository->delete($rule),
                null !== $channel && null !== $rule => $rule->pointTo($channel),
                null !== $channel => $this->ruleRepository->persist(new AnnouncementRule($target, $channel)),
                default => null,
            };
        }

        $this->ruleRepository->flush();
    }

    /**
     * Le top hebdo part le lundi dans ce channel ; `null` le désactive. Le channel du top ne peut pas être supprimé.
     * Le contrôleur vérifie avant qu'un channel par défaut existe, comme pour le routage.
     */
    public function setWeeklyTop(?AnnouncementChannel $channel): void
    {
        $this->route([AnnouncementTarget::WeeklyTop->value => $channel], AnnouncementTarget::WeeklyTop);
    }

    /** @throws DuplicateChannelNameException */
    private function availableName(AnnouncementChannelSubmission $submission, ?AnnouncementChannel $channel): string
    {
        $name = trim((string) $submission->name);
        $holder = $this->channelRepository->findOneByName($name);
        if (null !== $holder && $holder !== $channel) {
            throw new DuplicateChannelNameException();
        }

        return $name;
    }
}
