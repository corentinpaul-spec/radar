<?php

declare(strict_types=1);

namespace App\Tests\Http;

use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Google Chat simulé en test, branché sur le seul transport des channels : il accepte tout message, sauf pour le jeton
 * `invalide` ; tout autre hôte répond une erreur explicite, pour qu'un appel imprévu se voie.
 */
final class ChatMockResponseFactory
{
    public const string INVALID_TOKEN = 'invalide';

    /** @var list<string> espaces Google visés par les messages reçus depuis le démarrage du noyau, dans l'ordre */
    public array $spaces = [];

    public function __invoke(string $_method, string $url): ResponseInterface
    {
        if ('chat.googleapis.com' !== parse_url($url, PHP_URL_HOST)) {
            return new MockResponse(sprintf('Appel réseau inattendu en test : %s', $url), ['http_code' => 599]);
        }

        $this->spaces[] = explode('/', (string) parse_url($url, PHP_URL_PATH))[3] ?? '';
        $query = [];
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $token = $query['token'] ?? null;
        if (\is_string($token) && hash_equals(self::INVALID_TOKEN, $token)) {
            return new JsonMockResponse(['error' => [
                'code' => 401,
                'message' => 'Request had invalid authentication credentials.',
            ]], ['http_code' => 401]);
        }

        return new JsonMockResponse(['name' => 'spaces/TEST/messages/1']);
    }
}
