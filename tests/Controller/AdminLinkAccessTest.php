<?php

declare(strict_types=1);

namespace App\Tests\Controller;

/** Répartition des droits : la liste et la gestion des comptes à l'admin permanent, le reste aux admins par statut. */
final class AdminLinkAccessTest extends AdminLinkListWebTestCase
{
    public function testOnlyThePermanentAdminReachesTheList(): void
    {
        $client = $this->statusAdminClient();
        $client->request('GET', '/');
        self::assertSelectorNotExists('[data-test="nav-links"]');
        $client->request('GET', '/admin/liens');
        self::assertResponseStatusCodeSame(403);

        $this->memberClient($client);
        $client->request('GET', '/admin/liens');
        self::assertResponseStatusCodeSame(403);
    }

    public function testStatusAdminKeepsTheirOtherAdministrationPages(): void
    {
        $client = $this->statusAdminClient();

        foreach (['/sources', '/channels', '/admin/categories'] as $path) {
            $client->request('GET', $path);
            self::assertResponseIsSuccessful();
            self::assertSelectorCount(3, '[data-test="admin-tabs"] [data-test="admin-tab"]');
            self::assertSelectorTextNotContains('[data-test="admin-tabs"]', 'Comptes');
            self::assertSelectorTextNotContains('[data-test="admin-tabs"]', 'Liens');
        }
    }

    public function testStatusAdminStillRemovesAndReannouncesFromTheCard(): void
    {
        $client = $this->statusAdminClient();
        $link = $this->listed($this->marker(), ['title' => 'Lien de la carte', 'announcedAt' => '-1 day']);

        $crawler = $client->request('GET', sprintf('/admin/liens/%d', (int) $link->getId()));
        self::assertResponseIsSuccessful();
        $client->submit($crawler->filter('[data-test="admin-link-reannounce-form"]')->form());
        self::assertResponseRedirects('/');

        $crawler = $client->request('GET', sprintf('/admin/liens/%d', (int) $link->getId()));
        $client->submit($crawler->filter('[data-test="admin-link-remove-form"]')->form());
        self::assertResponseRedirects('/');
        self::assertNull($this->find((int) $link->getId()));
    }
}
