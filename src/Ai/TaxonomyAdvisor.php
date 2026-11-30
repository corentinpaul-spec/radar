<?php

declare(strict_types=1);

namespace App\Ai;

/** IA de la mise en cohérence : renommages et fusions de quasi-doublons du référentiel de catégories. */
interface TaxonomyAdvisor
{
    /**
     * @param non-empty-list<CategorySummary> $categories
     *
     * @throws AiAdvisorException
     */
    public function advise(array $categories): TaxonomyAdvice;
}
