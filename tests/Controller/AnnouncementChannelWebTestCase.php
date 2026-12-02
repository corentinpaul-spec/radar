<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\AnnouncementChannel;
use App\Entity\AnnouncementRule;
use App\Enum\Type\AnnouncementTarget;
use App\Repository\AnnouncementChannelRepository;
use App\Repository\AnnouncementRuleRepository;
use App\Service\AnnouncementChannelManager;
use App\Service\GoogleChatWebhook;
use App\Tests\Http\ChatMockResponseFactory;

/**
 * Channels d'annonce sur le Google Chat simulé de `ChatMockResponseFactory`. La base de test n'est pas remise à zéro entre
 * deux tests : chaque test qui change le routage le restaure, pour garder celui des fixtures (« Google Chat » en défaut
 * général et RSS, espace Google `ESPACE-DE-TEST`).
 */
abstract class AnnouncementChannelWebTestCase extends SourceWebTestCase
{
    protected const string FIXTURE_SPACE = 'ESPACE-DE-TEST';

    /** @var array<string, ?int>|null id du channel de chaque cible avant le premier changement du test */
    private ?array $savedRouting = null;

    #[\Override]
    protected function tearDown(): void
    {
        $saved = $this->savedRouting;
        if (null !== $saved) {
            $this->manager()->route(array_map(fn(?int $id): ?AnnouncementChannel => null === $id
                ? null
                : $this->channelRepository()->find($id), $saved));
        }

        parent::tearDown();
    }

    /** @param array<string, ?AnnouncementChannel> $changes cibles à changer, les autres gardent leur channel */
    protected function route(array $changes): void
    {
        $current = $this->manager()->routing();
        $this->savedRouting ??= array_map(
            static fn(?AnnouncementChannel $channel): ?int => $channel?->getId(),
            $current,
        );
        $this->manager()->route([...$current, ...$changes]);
    }

    protected function createChannel(
        string $googleSpace,
        #[\SensitiveParameter]
        string $token = 'jeton',
    ): AnnouncementChannel {
        $channel = new AnnouncementChannel(
            'Channel ' . $googleSpace,
            GoogleChatWebhook::fromUrl(sprintf(
                'https://chat.googleapis.com/v1/spaces/%s/messages?key=cle&token=%s',
                $googleSpace,
                $token,
            )),
            new \DateTimeImmutable(),
        );
        $this->channelRepository()->save($channel);

        return $channel;
    }

    /** Joue `$test` comme sur une installation neuve, sans channel par défaut, puis remet le défaut des fixtures. */
    protected function withoutDefaultChannel(\Closure $test): void
    {
        $general = $this->ruleRepository()->findAllIndexedByTarget()['general'] ?? null;
        self::assertNotNull($general);
        $channelId = (int) $general->getChannel()->getId();
        $this->ruleRepository()->delete($general);
        $this->ruleRepository()->flush();

        try {
            $test();
        } finally {
            $channel = $this->channelRepository()->find($channelId);
            self::assertNotNull($channel);
            $this->ruleRepository()->persist(new AnnouncementRule(AnnouncementTarget::General, $channel));
            $this->ruleRepository()->flush();
        }
    }

    /** @return list<string> espaces Google visés depuis la dernière requête du client */
    protected function googleSpacesReached(): array
    {
        $factory = self::getContainer()->get(ChatMockResponseFactory::class);
        self::assertInstanceOf(ChatMockResponseFactory::class, $factory);

        return $factory->spaces;
    }

    protected function channelRepository(): AnnouncementChannelRepository
    {
        $repository = self::getContainer()->get(AnnouncementChannelRepository::class);
        self::assertInstanceOf(AnnouncementChannelRepository::class, $repository);

        return $repository;
    }

    private function ruleRepository(): AnnouncementRuleRepository
    {
        $repository = self::getContainer()->get(AnnouncementRuleRepository::class);
        self::assertInstanceOf(AnnouncementRuleRepository::class, $repository);

        return $repository;
    }

    private function manager(): AnnouncementChannelManager
    {
        $manager = self::getContainer()->get(AnnouncementChannelManager::class);
        self::assertInstanceOf(AnnouncementChannelManager::class, $manager);

        return $manager;
    }
}
