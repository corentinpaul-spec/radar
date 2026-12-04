<?php

declare(strict_types=1);

namespace App\Tests\Controller;

/**
 * Chaque membre change son mot de passe lui-même ; un mot de passe choisi par un admin (création, réinitialisation)
 * est provisoire et doit l'être avant d'aller plus loin.
 */
final class AccountPasswordTest extends AdminUserWebTestCase
{
    private const string PATH = '/mon-compte/mot-de-passe';
    private const string NEW_PASSWORD = 'mon-propre-mot-de-passe';

    public function testProvisionalPasswordLeadsToThePasswordPageUntilChanged(): void
    {
        $client = self::createClient();
        $account = $this->provisionalAccount();
        $this->logInWithForm($client, $account->getUserIdentifier(), self::PASSWORD);

        $client->request('GET', '/');
        self::assertResponseRedirects(self::PATH);

        $this->submit($client, $this->values(self::PASSWORD, self::NEW_PASSWORD), self::PATH, 'account_password');
        self::assertResponseRedirects('/');
        $client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[role="alert"]', 'Mot de passe changé');

        $this->logInWithForm($client, $account->getUserIdentifier(), self::PASSWORD);
        self::assertResponseRedirects('/login');
        $this->logInWithForm($client, $account->getUserIdentifier(), self::NEW_PASSWORD);
        self::assertResponseRedirects('/');
        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
    }

    public function testWrongCurrentPasswordIsRefused(): void
    {
        $client = self::createClient();
        $account = $this->provisionalAccount();
        $this->logInWithForm($client, $account->getUserIdentifier(), self::PASSWORD);

        $this->submit(
            $client,
            $this->values('pas-le-bon-mot-de-passe', self::NEW_PASSWORD),
            self::PATH,
            'account_password',
        );

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[data-test="account-password-form"]', 'Mot de passe actuel incorrect');
    }

    public function testNewPasswordOfElevenCharactersIsRefused(): void
    {
        $client = self::createClient();
        $account = $this->provisionalAccount();
        $this->logInWithForm($client, $account->getUserIdentifier(), self::PASSWORD);

        $this->submit($client, $this->values(self::PASSWORD, 'onze-chars!'), self::PATH, 'account_password');

        self::assertResponseStatusCodeSame(422);
    }

    public function testMemberReachesThePageFromTheMenu(): void
    {
        $client = $this->loggedClient();
        $crawler = $client->request('GET', '/');

        $client->click($crawler->filter('a[data-test="nav-account-password"]')->link());

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-test="account-password-form"]');
    }

    /** @return array<string, mixed> */
    private function values(string $current, string $new): array
    {
        return ['currentPassword' => $current, 'newPassword' => ['first' => $new, 'second' => $new]];
    }
}
