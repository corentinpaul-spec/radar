<?php

declare(strict_types=1);

namespace App\Tests\Ai;

use App\Ai\AiAdvisorException;
use App\Ai\CategorySummary;
use App\Ai\TaxonomyAdvice;
use App\Ai\TaxonomyAdvisor;

/** IA de la mise en cohérence sans réseau : aucune proposition par défaut, `respond()` programme la suivante. */
final class FakeTaxonomyAdvisor implements TaxonomyAdvisor
{
    /** @var list<list<CategorySummary>> */
    public array $calls = [];

    private ?\Closure $next = null;

    /** @param \Closure(list<CategorySummary>): TaxonomyAdvice $response */
    public function respond(\Closure $response): void
    {
        $this->next = $response;
    }

    public function fail(string $message = 'Ollama injoignable.'): void
    {
        $this->next = static fn(): never => throw new AiAdvisorException($message);
    }

    #[\Override]
    public function advise(array $categories): TaxonomyAdvice
    {
        $this->calls[] = $categories;
        $next = $this->next;
        $this->next = null;
        if (null !== $next) {
            /** @var TaxonomyAdvice */
            return $next($categories);
        }

        return new TaxonomyAdvice();
    }
}
