<?php

declare(strict_types=1);

namespace App\Tests\Controller;

/**
 * La reprise de l'historique Chat (lien daté et attribué à un autre membre) et le design system sont réservés à
 * l'admin permanent : un membre ne poste pas au nom d'un collègue.
 */
final class PermanentAdminPagesTest extends AdminLinkListWebTestCase
{
    public function testMemberCanNeitherSeedNorSeeTheDesignSystem(): void
    {
        $client = $this->memberClient();

        $client->request('GET', '/liens/reprendre');
        self::assertResponseStatusCodeSame(403);

        $client->request('GET', '/design-system');
        self::assertResponseStatusCodeSame(403);
    }

    public function testMemberIsNotOfferedTheSeedEntry(): void
    {
        $client = $this->memberClient();

        $client->request('GET', '/liens/ajouter');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('[data-test="link-seed-entry"]');
    }

    public function testStatusAdminCannotSeedEither(): void
    {
        $client = $this->statusAdminClient();

        $client->request('GET', '/liens/reprendre');

        self::assertResponseStatusCodeSame(403);
    }
}
