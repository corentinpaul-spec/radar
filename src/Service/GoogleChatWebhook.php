<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\InvalidWebhookUrlException;

/** Adresse de webhook entrant telle que Google Chat la donne : `https://chat.googleapis.com/v1/spaces/…/messages?key=…&token=…`. */
final readonly class GoogleChatWebhook
{
    private function __construct(
        public string $space,
        #[\SensitiveParameter]
        private string $key,
        #[\SensitiveParameter]
        private string $token,
    ) {}

    /** @throws InvalidWebhookUrlException */
    public static function fromUrl(#[\SensitiveParameter] string $url): self
    {
        $parts = parse_url($url);
        $matches = [];
        $query = [];
        if (
            false === $parts
            || 'https' !== ($parts['scheme'] ?? null)
            || 'chat.googleapis.com' !== ($parts['host'] ?? null)
            || 1 !== preg_match('#^/v1/spaces/([^/]+)/messages$#', $parts['path'] ?? '', $matches)
        ) {
            throw new InvalidWebhookUrlException();
        }

        parse_str($parts['query'] ?? '', $query);
        $key = $query['key'] ?? null;
        $token = $query['token'] ?? null;
        if (!\is_string($key) || '' === $key || !\is_string($token) || '' === $token) {
            throw new InvalidWebhookUrlException();
        }

        return new self($matches[1] ?? '', $key, $token);
    }

    public function url(): string
    {
        return sprintf('https://chat.googleapis.com/v1/spaces/%s/messages?%s', $this->space, http_build_query([
            'key' => $this->key,
            'token' => $this->token,
        ], encoding_type: PHP_QUERY_RFC3986));
    }

    public function dsn(): string
    {
        return sprintf(
            'googlechat://%s:%s@default/%s',
            rawurlencode($this->key),
            rawurlencode($this->token),
            $this->space,
        );
    }
}
