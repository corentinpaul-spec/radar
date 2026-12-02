<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Enum\Type\AnnouncementTarget;
use App\Repository\AnnouncementRuleRepository;
use App\Tests\Http\ChatMockResponseFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

final class AdminAnnouncementChannelControllerTest extends AnnouncementChannelWebTestCase
{
    public function testMemberWhoIsNotAdminIsRefused(): void
    {
        $client = self::createClient();
        $this->logInAs($client, 'marie@example.com');

        $client->request('GET', '/channels');

        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminAddsRenamesAndRemovesASpaceWithoutEverShowingItsAddress(): void
    {
        $client = $this->loggedClient();
        $googleSpace = 'AJOUT-' . uniqid();
        $name = 'Veille ' . $googleSpace;

        $this->add($client, $name, $this->url($googleSpace, 'jeton-secret'));
        self::assertResponseRedirects('/channels');
        $client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', sprintf('Channel « %s » ajouté.', $name));
        self::assertSelectorTextContains('[data-test="channel-help"]', 'Comment ça marche');
        self::assertSelectorTextContains('[data-test="channel-list"]', 'spaces/' . $googleSpace);
        self::assertStringNotContainsString('jeton-secret', (string) $client->getResponse()->getContent());

        $channel = $this->channelRepository()->findOneByName($name);
        self::assertNotNull($channel);
        $path = sprintf('/channels/%d/modifier', (int) $channel->getId());
        $client->request('GET', $path);
        self::assertStringNotContainsString('jeton-secret', (string) $client->getResponse()->getContent());
        $this->submit($client, ['name' => $name . ' renommé', 'webhookUrl' => ''], $path, 'announcement_channel');
        self::assertResponseRedirects('/channels');

        $renamed = $this->channelRepository()->findOneByName($name . ' renommé');
        self::assertNotNull($renamed);
        self::assertSame('spaces/' . $googleSpace, $renamed->getGoogleSpace());
        self::assertSame($this->url($googleSpace, 'jeton-secret'), $renamed->getWebhook()->url());

        $crawler = $client->request('GET', '/channels');
        $client->submit(
            $crawler
                ->filter('[data-test="channel-row"]')
                ->reduce(static fn(Crawler $row): bool => str_contains($row->text(), $name . ' renommé'))
                ->filter('[data-test="channel-remove"]')
                ->form(),
        );
        self::assertResponseRedirects('/channels');
        self::assertNull($this->channelRepository()->findOneByName($name . ' renommé'));
    }

    public function testDuplicateNameAndForeignAddressAreRefused(): void
    {
        $client = $this->loggedClient();

        $this->add($client, 'Google Chat', $this->url('DOUBLON-' . uniqid()));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[data-test="channel-form"]', 'Un channel porte déjà ce nom.');

        $this->add($client, '   ', $this->url('BLANC-' . uniqid()));
        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->channelRepository()->findOneByName(''));

        $this->add($client, 'Ailleurs ' . uniqid(), 'https://hooks.slack.com/services/T000/B000/XXXX');
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[data-test="channel-form"]', 'Adresse de webhook Google Chat attendue');
    }

    public function testChannelChosenInTheRoutingCannotBeRemoved(): void
    {
        $client = $this->loggedClient();
        $videos = $this->createChannel('UTILISE-' . uniqid());
        $this->route(['youtube' => $videos]);

        $crawler = $client->request('GET', '/channels');
        $client->submit($this->row($crawler, $videos->getName())->filter('[data-test="channel-remove"]')->form());
        $client->followRedirect();

        self::assertSelectorTextContains('[role="alert"]', sprintf(
            'Le channel « %s » sert encore au routage (Vidéo YouTube)',
            $videos->getName(),
        ));
        self::assertNotNull($this->channelRepository()->findOneByName($videos->getName()));
    }

    public function testTestingASpaceSaysWhetherTheMessageWentThrough(): void
    {
        $client = $this->loggedClient();
        $broken = $this->createChannel('CASSE-' . uniqid(), ChatMockResponseFactory::INVALID_TOKEN);

        $crawler = $client->request('GET', '/channels');
        $client->submit($this->row($crawler, 'Google Chat')->filter('[data-test="channel-test"]')->form());
        self::assertSame([self::FIXTURE_SPACE], $this->googleSpacesReached());
        $client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', 'Message de test envoyé dans « Google Chat ».');

        $crawler = $client->request('GET', '/channels');
        $client->submit($this->row($crawler, $broken->getName())->filter('[data-test="channel-test"]')->form());
        $client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', sprintf('Échec du test de « %s »', $broken->getName()));
        self::assertSelectorTextContains('[role="alert"]', 'invalid authentication credentials');
    }

    public function testRoutingIsSavedFromThePage(): void
    {
        $client = $this->loggedClient();
        $videos = $this->createChannel('VIDEOS-' . uniqid());
        $this->route([]);

        $crawler = $client->request('GET', '/channels');
        self::assertSelectorNotExists('[data-test="routing-general"]');
        self::assertSelectorTextContains(
            '[data-test="routing-github"] option[value=""]',
            'Channel par défaut (Google Chat)',
        );
        $form = $crawler->filter('[data-test="routing-form"]')->form();
        $form['announcement_routing[youtube]'] = (string) $videos->getId();
        $form['announcement_routing[rss]'] = '';
        $client->submit($form);

        self::assertResponseRedirects('/channels');
        $rules = self::getContainer()->get(AnnouncementRuleRepository::class);
        self::assertInstanceOf(AnnouncementRuleRepository::class, $rules);
        self::assertSame($videos->getId(), $rules->findChannelFor(AnnouncementTarget::YouTube)?->getId());
        self::assertNull($rules->findChannelFor(AnnouncementTarget::Rss));
        self::assertSame('Google Chat', $rules->findChannelFor(AnnouncementTarget::General)?->getName());
    }

    private function add(KernelBrowser $client, string $name, string $url): void
    {
        $this->submit($client, ['name' => $name, 'webhookUrl' => $url], '/channels', 'announcement_channel');
    }

    private function url(string $googleSpace, #[\SensitiveParameter] string $token = 'jeton'): string
    {
        return sprintf('https://chat.googleapis.com/v1/spaces/%s/messages?key=cle&token=%s', $googleSpace, $token);
    }

    private function row(Crawler $crawler, string $name): Crawler
    {
        return $crawler
            ->filter('[data-test="channel-row"]')
            ->reduce(
                static fn(Crawler $row): bool => $name === trim($row->filter('[data-test="channel-row-name"]')->text()),
            );
    }
}
