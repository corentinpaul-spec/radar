<?php

declare(strict_types=1);

namespace App\Ai;

/**
 * Réponse du classement : une proposition par lien. Volontairement sans `#[Assert\Valid]` sur la liste : une
 * proposition invalide n'écarte que son lien, jamais toute la réponse.
 */
final class LinkAdvice
{
    /** @var list<LinkAdviceItem> */
    public array $items = [];
}
