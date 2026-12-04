<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\Form\Model\LinkSubmission;
use App\State\ExtensionLinkProcessor;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Les règles d'ajout sont celles du formulaire : le Processor valide une `LinkSubmission`. Seules les catégories sont
 * bornées ici, avant le Processor : la requête qui les charge ne voit jamais plus de trois ids.
 */
#[ApiResource(shortName: 'Link', operations: [
    new Post(uriTemplate: '/extension/links', processor: ExtensionLinkProcessor::class),
])]
final class ExtensionLink
{
    /** @param list<int> $categories */
    public function __construct(
        #[ApiProperty(identifier: true, writable: false)]
        public ?int $id = null,
        public ?string $url = null,
        public ?string $context = null,
        #[Assert\Count(max: LinkSubmission::MAX_CATEGORIES, maxMessage: 'Un lien porte au plus trois catégories.')]
        #[Assert\All([new Assert\Type('int')])]
        public array $categories = [],
        #[ApiProperty(writable: false)]
        public ?string $cardUrl = null,
    ) {}
}
