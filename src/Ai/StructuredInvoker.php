<?php

declare(strict_types=1);

namespace App\Ai;

use Symfony\AI\Platform\Exception\ExceptionInterface as PlatformException;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\PlatformInterface;
use Symfony\AI\Platform\PlatformOptions;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpException;

/**
 * Un appel à la plateforme d'IA de l'environnement (Ollama en dev, Anthropic en prod) avec une réponse structurée.
 * Les données envoyées sont du JSON joint aux consignes, jamais mêlé à elles.
 */
final readonly class StructuredInvoker
{
    public function __construct(
        private PlatformInterface $platform,
    ) {}

    /**
     * @template T of object
     *
     * @param array<string, mixed> $data
     * @param class-string<T>      $responseClass
     *
     * @return T
     *
     * @throws AiAdvisorException
     */
    public function invoke(
        string $model,
        string $instructions,
        array $data,
        string $responseClass,
        int $maxOutputTokens,
    ): object {
        if ('' === $model) {
            throw new AiAdvisorException('IA non configurée : aucun modèle défini.');
        }

        $messages = new MessageBag(
            Message::forSystem($instructions),
            Message::ofUser(json_encode(
                $data,
                \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES,
            )),
        );

        try {
            return $this->platform->invoke($model, $messages, [
                'response_format' => $responseClass,
                PlatformOptions::MAX_OUTPUT_TOKENS => $maxOutputTokens,
            ])->asObject($responseClass);
        } catch (PlatformException|HttpException $exception) {
            throw new AiAdvisorException('IA indisponible : ' . $exception->getMessage(), previous: $exception);
        }
    }
}
