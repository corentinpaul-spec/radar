<?php

declare(strict_types=1);

namespace App\Tests\Ai;

use App\Ai\AiAdvisorException;
use App\Ai\LinkAdvice;
use App\Ai\LinkAdviceItem;
use App\Ai\LinkAdvisor;
use App\Entity\Link;

/**
 * IA du classement sans réseau. Par défaut : « Suivre l'IA générative » pour un lien à classer, une description fixe
 * pour un lien sans description. `respond()` programme la réponse suivante (proposition ou erreur).
 */
final class FakeLinkAdvisor implements LinkAdvisor
{
    public const string CATEGORY = 'Suivre l\'IA générative';
    public const string DESCRIPTION = 'Un retour d\'expérience utile pour l\'équipe.';

    /** @var list<list<Link>> */
    public array $calls = [];

    private ?\Closure $next = null;

    /** @param \Closure(list<Link>, list<string>): LinkAdvice $response */
    public function respond(\Closure $response): void
    {
        $this->next = $response;
    }

    public function fail(string $message = 'Ollama injoignable.'): void
    {
        $this->next = static fn(): never => throw new AiAdvisorException($message);
    }

    #[\Override]
    public function advise(array $links, array $categoryNames): LinkAdvice
    {
        $this->calls[] = $links;
        $next = $this->next;
        $this->next = null;
        if (null !== $next) {
            /** @var LinkAdvice */
            return $next($links, $categoryNames);
        }

        $advice = new LinkAdvice();
        foreach ($links as $link) {
            $advice->items[] = self::item(
                (int) $link->getId(),
                $link->isUnclassified() ? [self::CATEGORY] : [],
                null === $link->getDescription() ? self::DESCRIPTION : null,
                null === $link->getSkillOrigin() ? str_contains($link->getUrl(), 'skills') : null,
            );
        }

        return $advice;
    }

    /** @param list<string> $categories */
    public static function item(
        int $linkId,
        array $categories,
        ?string $description,
        ?bool $skill = null,
    ): LinkAdviceItem {
        $item = new LinkAdviceItem();
        $item->linkId = $linkId;
        $item->categories = $categories;
        $item->description = $description;
        $item->skill = $skill;

        return $item;
    }
}
