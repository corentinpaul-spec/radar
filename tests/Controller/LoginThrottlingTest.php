<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * La page de connexion passe par App\Security\LoginRateLimiter. En test, les compteurs vivent dans un pool `array` vidé
 * entre deux requêtes : les essais sont consommés juste avant l'unique requête.
 */
final class LoginThrottlingTest extends WebTestCase
{
    public function testEmailBeyondTwentyAttemptsIsRefusedEvenWithTheRightPassword(): void
    {
        $client = self::createClient();
        $limiter = self::getContainer()->get('limiter.login_email');
        self::assertInstanceOf(RateLimiterFactoryInterface::class, $limiter);
        $secret = self::getContainer()->getParameter('kernel.secret');
        self::assertIsString($secret);
        $limiter->create(hash_hmac(algo: 'sha256', data: 'admin@example.com', key: $secret))->consume(20);

        $client->request(
            'POST',
            '/login',
            ['_username' => 'admin@example.com', '_password' => 'password', '_csrf_token' => 'csrf-token'],
            server: ['HTTP_ORIGIN' => 'http://localhost', 'REMOTE_ADDR' => '198.51.100.20'],
        );

        self::assertResponseRedirects('/login');
        $client->followRedirect();
        self::assertSelectorTextContains('body', 'Trop de tentatives');
    }
}
