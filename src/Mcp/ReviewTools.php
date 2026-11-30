<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Entity\Link;
use App\Repository\AiLinkRepository;
use App\Service\AiLinkReviser;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Exception\ToolCallException;

/**
 * Relecture par Claude Code de liens déjà complétés : reclasser, réécrire une description de l'IA. Rien n'est annoncé.
 * « applied » dit si Radar a été modifié ; « journal » donne les entrées ajoutées, avec la raison d'un refus.
 */
final readonly class ReviewTools
{
    public function __construct(
        private McpPasses $passes,
        private AiLinkRepository $linkRepository,
        private AiLinkReviser $linkReviser,
    ) {}

    /**
     * Remplace les catégories d'un lien déjà classé, y compris celles posées par un membre, sans l'annoncer à nouveau.
     * Un lien « à classer » se classe avec classify_link. Réservé aux erreurs nettes de classement.
     *
     * @param int          $passId     identifiant rendu par start_pass
     * @param int          $linkId     identifiant rendu par list_links
     * @param list<string> $categories une à trois catégories : noms exacts de catégories existantes, ou nouvelles catégories-besoin
     *
     * @return array{applied: bool, journal: list<array{type: string, label: string, detail: string|null, at: string}>}
     */
    #[McpTool(name: 'reclassify_link')]
    public function reclassify(int $passId, int $linkId, array $categories): array
    {
        $pass = $this->passes->open($passId);
        $before = \count($pass->getEntries());
        $applied = $this->linkReviser->reclassify($pass, $this->link($linkId), $categories);

        return McpPasses::outcome($pass, $before, $applied);
    }

    /**
     * Réécrit une description posée par l'IA (« descriptionOrigin » à « ai » dans list_links), sans annonce. Une
     * description venue de la page ou d'un membre n'est jamais remplacée.
     *
     * @param int    $passId      identifiant rendu par start_pass
     * @param int    $linkId      identifiant rendu par list_links
     * @param string $description une phrase courte en français qui dit ce que le lien apporte
     *
     * @return array{applied: bool, journal: list<array{type: string, label: string, detail: string|null, at: string}>}
     */
    #[McpTool(name: 'redescribe_link')]
    public function redescribe(int $passId, int $linkId, string $description): array
    {
        $pass = $this->passes->open($passId);
        $before = \count($pass->getEntries());
        $applied = $this->linkReviser->redescribe($pass, $this->link($linkId), $description);

        return McpPasses::outcome($pass, $before, $applied);
    }

    private function link(int $linkId): Link
    {
        return (
            $this->linkRepository->find($linkId) ?? throw new ToolCallException(\sprintf(
                'Lien #%d introuvable.',
                $linkId,
            ))
        );
    }
}
