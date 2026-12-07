<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\AnnouncementChannel;
use App\Enum\Type\AnnouncementTarget;
use App\Repository\AnnouncementRuleRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

/** Réglage du top hebdo dans l'onglet Channels : sa règle vaut activation, son channel est la destination. */
final class WeeklyTopSettingTest extends AnnouncementChannelWebTestCase
{
    #[\Override]
    protected function tearDown(): void
    {
        // La base n'est pas remise à zéro : le top des fixtures est désactivé.
        $rule = $this->rules()->findAllIndexedByTarget()[AnnouncementTarget::WeeklyTop->value] ?? null;
        if (null !== $rule) {
            $this->rules()->delete($rule);
            $this->rules()->flush();
        }

        parent::tearDown();
    }

    public function testAdminEnablesChangesThenDisablesTheWeeklyTop(): void
    {
        $client = $this->loggedClient();
        $crawler = $client->request('GET', '/channels');
        // Désactivé par défaut : aucun channel choisi, le choix vide « Désactivé » s'affiche.
        self::assertSelectorNotExists('[data-test="weekly-top-channel"] option[selected]');
        self::assertSelectorNotExists('[data-test="routing-weekly_top"]');

        $default = $this->channelRepository()->findOneByName('Google Chat');
        self::assertNotNull($default);
        $this->save($client, $crawler, $default);
        self::assertResponseRedirects('/channels');
        $client->followRedirect();
        self::assertSelectorTextContains(
            '[role="alert"]',
            'Top hebdo envoyé chaque lundi à 10 h dans « Google Chat ».',
        );
        self::assertSame($default->getId(), $this->weeklyTopChannel()?->getId());

        $other = $this->createChannel('TOP-' . uniqid());
        $this->save($client, $client->request('GET', '/channels'), $other);
        self::assertSame($other->getId(), $this->weeklyTopChannel()?->getId());

        $this->save($client, $client->request('GET', '/channels'), null);
        $client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', 'Top hebdo désactivé.');
        self::assertNull($this->weeklyTopChannel());
    }

    public function testTheWeeklyTopChannelCannotBeRemoved(): void
    {
        $client = $this->loggedClient();
        $channel = $this->createChannel('TOP-' . uniqid());
        $this->save($client, $client->request('GET', '/channels'), $channel);

        $crawler = $client->request('GET', '/channels');
        $client->submit(
            $crawler
                ->filter('[data-test="channel-row"]')
                ->reduce(static fn(Crawler $row): bool => str_contains($row->text(), $channel->getName()))
                ->filter('[data-test="channel-remove"]')
                ->form(),
        );
        $client->followRedirect();

        self::assertSelectorTextContains('[role="alert"]', 'Top hebdo');
        self::assertNotNull($this->channelRepository()->findOneByName($channel->getName()));
    }

    public function testWithoutADefaultChannelTheWeeklyTopIsRefused(): void
    {
        $client = $this->loggedClient();
        $form = $client->request('GET', '/channels')->filter('[data-test="weekly-top-form"]')->form();
        $default = $this->channelRepository()->findOneByName('Google Chat');
        self::assertNotNull($default);
        $form['weekly_top[channel]'] = (string) $default->getId();

        $this->withoutDefaultChannel(function () use ($client, $form): void {
            $client->submit($form);

            self::assertResponseRedirects('/channels');
            self::assertNull($this->weeklyTopChannel());
            $client->followRedirect();
            self::assertSelectorTextContains('[role="alert"]', 'Top hebdo non enregistré');
            self::assertSelectorNotExists('[data-test="weekly-top-form"]');
        });
    }

    public function testMemberWhoIsNotAdminIsRefused(): void
    {
        $client = self::createClient();
        $this->logInAs($client, 'marie@example.com');

        $client->request('POST', '/channels/top-hebdo');

        self::assertResponseStatusCodeSame(403);
    }

    private function save(KernelBrowser $client, Crawler $crawler, ?AnnouncementChannel $channel): void
    {
        $form = $crawler->filter('[data-test="weekly-top-form"]')->form();
        $form['weekly_top[channel]'] = null === $channel ? '' : (string) $channel->getId();
        $client->submit($form);
    }

    private function weeklyTopChannel(): ?AnnouncementChannel
    {
        return $this->rules()->findChannelFor(AnnouncementTarget::WeeklyTop);
    }

    private function rules(): AnnouncementRuleRepository
    {
        $repository = self::getContainer()->get(AnnouncementRuleRepository::class);
        self::assertInstanceOf(AnnouncementRuleRepository::class, $repository);

        return $repository;
    }
}
