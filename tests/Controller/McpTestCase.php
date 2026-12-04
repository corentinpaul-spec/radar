<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\AiPass;
use App\Entity\Category;
use App\Entity\Link;
use App\Enum\Type\SourceType;
use App\Repository\CategoryRepository;
use App\Repository\UserRepository;
use App\Service\Preview\LinkPreview;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Accès de Claude Code par MCP : jeton de `.env.test`, protocole JSON-RPC sur `/mcp`, une IP au hasard par test. */
abstract class McpTestCase extends WebTestCase
{
    protected const string TOKEN = 'jeton-mcp-de-test-0123456789abcdef';

    protected KernelBrowser $client;

    private string $ip;

    private ?string $sessionId = null;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->client = self::createClient();
        $this->client->disableReboot();
        // Journal vide : le plafond de fusions se compte sur 24 h, tous passages confondus.
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->createQuery('DELETE FROM ' . AiPass::class . ' p')->execute();
        $this->ip = sprintf(
            '10.%d.%d.%d',
            random_int(min: 0, max: 255),
            random_int(min: 0, max: 255),
            random_int(min: 1, max: 254),
        );
    }

    protected function initialize(): void
    {
        $this->rpc('initialize', [
            'protocolVersion' => '2025-06-18',
            'capabilities' => new \stdClass(),
            'clientInfo' => ['name' => 'claude-code-test', 'version' => '1.0.0'],
        ]);
        $this->sessionId = $this->client->getResponse()->headers->get('Mcp-Session-Id');
        self::assertNotNull($this->sessionId);
        $this->post(['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], self::TOKEN);
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed> contenu structuré rendu par l'outil
     */
    protected function tool(string $name, array $arguments = []): array
    {
        $result = $this->rpc('tools/call', ['name' => $name, 'arguments' => (object) $arguments]);
        self::assertFalse($result['isError'] ?? false, (string) json_encode($result, \JSON_UNESCAPED_UNICODE));
        self::assertIsArray($result['structuredContent'] ?? null);
        /** @var array<string, mixed> */
        return $result['structuredContent'];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed> résultat JSON-RPC
     */
    protected function rpc(string $method, array $params = []): array
    {
        $this->post([
            'jsonrpc' => '2.0',
            'id' => random_int(min: 1, max: \PHP_INT_MAX),
            'method' => $method,
            'params' => (object) $params,
        ], self::TOKEN);
        self::assertResponseIsSuccessful();
        /** @var array<string, mixed> $body */
        $body = json_decode(
            (string) $this->client->getResponse()->getContent(),
            associative: true,
            flags: \JSON_THROW_ON_ERROR,
        );
        self::assertIsArray($body['result'] ?? null, (string) json_encode($body, \JSON_UNESCAPED_UNICODE));
        /** @var array<string, mixed> */
        return $body['result'];
    }

    /** @param array<string, mixed> $message */
    protected function post(array $message, #[\SensitiveParameter] ?string $token): void
    {
        $server = [
            'HTTP_ACCEPT' => 'application/json, text/event-stream',
            'CONTENT_TYPE' => 'application/json',
            'REMOTE_ADDR' => $this->ip,
        ];
        if (null !== $token) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
        }

        if (null !== $this->sessionId) {
            $server['HTTP_MCP_SESSION_ID'] = $this->sessionId;
        }

        $this->client->request('POST', '/mcp', server: $server, content: json_encode($message, \JSON_THROW_ON_ERROR));
    }

    protected function link(): Link
    {
        $url = sprintf('https://example.com/mcp/%s', uniqid());
        $link = new Link(
            $url,
            $url,
            [],
            $this->service(UserRepository::class)->findOneByEmail('marie@example.com') ?? self::fail('Compte absent.'),
            new \DateTimeImmutable(),
            SourceType::Article,
        );
        $link->applyPreview(new LinkPreview(title: 'Maestro ' . uniqid()), null, null, new \DateTimeImmutable());
        $this->entityManager()->persist($link);
        $this->entityManager()->flush();

        return $link;
    }

    protected function category(): Category
    {
        $category = new Category('Besoin MCP ' . uniqid(), new \DateTimeImmutable());
        $this->service(CategoryRepository::class)->save($category);

        return $category;
    }

    protected function entityManager(): EntityManagerInterface
    {
        return $this->service(EntityManagerInterface::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    protected function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }

    /** @return list<array<string, mixed>> */
    protected static function listOf(mixed $value): array
    {
        self::assertIsList($value);
        self::assertContainsOnlyArray($value);

        /** @var list<array<string, mixed>> $value */
        return $value;
    }
}
