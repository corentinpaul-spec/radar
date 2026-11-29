<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\State\SharedLinkProcessor;

/** Partage en un geste depuis l'app iPhone : le lien arrive sans catégorie, « à classer ». */
#[ApiResource(shortName: 'SharedLink', operations: [
    new Post(uriTemplate: '/extension/shared-links', validate: false, processor: SharedLinkProcessor::class),
])]
final class SharedLink
{
    public function __construct(
        #[ApiProperty(identifier: true, writable: false)]
        public ?int $id = null,
        public ?string $url = null,
        public ?string $text = null,
        #[ApiProperty(writable: false)]
        public ?string $cardUrl = null,
    ) {}
}
