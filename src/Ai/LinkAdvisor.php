<?php

declare(strict_types=1);

namespace App\Ai;

use App\Entity\Link;

/** IA du classement : pour des liens à compléter et les catégories existantes, une proposition par lien. */
interface LinkAdvisor
{
    /**
     * @param non-empty-list<Link> $links
     * @param list<string>         $categoryNames
     *
     * @throws AiAdvisorException
     */
    public function advise(array $links, array $categoryNames): LinkAdvice;
}
