<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Entity\Category;
use App\Entity\Link;
use App\Repository\AiLinkRepository;
use App\Repository\CategoryRepository;
use App\Service\AiCategoryCurator;
use App\Service\AiLinkCurator;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Exception\ToolCallException;

/**
 * Écritures de Claude Code, appliquées par les mêmes règles qu'un passage de Radar et inscrites à son journal.
 * « applied » dit si Radar a été modifié ; « journal » donne les entrées ajoutées, avec la raison d'un refus.
 */
final readonly class WriteTools
{
    public function __construct(
        private McpPasses $passes,
        private AiLinkRepository $linkRepository,
        private CategoryRepository $categoryRepository,
        private AiLinkCurator $linkCurator,
        private AiCategoryCurator $categoryCurator,
    ) {}

    /**
     * Classe un lien « à classer » (une à trois catégories, existantes ou créées sans équipe) et, s'il n'a pas de
     * description, le décrit dans le même geste : l'annonce Google Chat du premier classement porte alors la
     * description. Le lien est annoncé, sauf s'il vient de la reprise de l'historique.
     *
     * @param int          $passId      identifiant rendu par start_pass
     * @param int          $linkId      identifiant rendu par list_eligible_links
     * @param list<string> $categories  noms exacts de catégories existantes, ou nouvelles catégories-besoin
     * @param string|null  $description une phrase courte en français, si le lien n'en a pas
     *
     * @return array{applied: bool, journal: list<array{type: string, label: string, detail: string|null, at: string}>}
     */
    #[McpTool(name: 'classify_link')]
    public function classify(int $passId, int $linkId, array $categories, ?string $description = null): array
    {
        $pass = $this->passes->open($passId);
        $before = \count($pass->getEntries());
        $applied = $this->linkCurator->complete($pass, $this->link($linkId), $categories, $description);

        return McpPasses::outcome($pass, $before, $applied);
    }

    /**
     * Dit si un lien est une skill, c'est-à-dire quelque chose que l'on installe dans un assistant IA : une skill
     * (SKILL.md), un plugin ou une marketplace de plugins, un serveur MCP, un agent, un recueil de prompts ou de règles.
     * Un article, une vidéo ou un post qui en parle n'en est pas une. À appeler pour un lien dont « needs » contient
     * « skill », ou pour corriger un marquage de l'IA ; un lien tranché par un membre est refusé, le membre a la
     * priorité. Un « false » au premier examen n'est pas journalisé.
     *
     * @param int  $passId identifiant rendu par start_pass
     * @param int  $linkId identifiant rendu par list_eligible_links ou list_links
     * @param bool $skill  true si le lien s'installe dans un assistant IA
     *
     * @return array{applied: bool, journal: list<array{type: string, label: string, detail: string|null, at: string}>}
     */
    #[McpTool(name: 'set_skill')]
    public function setSkill(int $passId, int $linkId, bool $skill): array
    {
        $pass = $this->passes->open($passId);
        $before = \count($pass->getEntries());
        $applied = $this->linkCurator->markSkill($pass, $this->link($linkId), $skill);

        return McpPasses::outcome($pass, $before, $applied);
    }

    /**
     * Décrit un lien qui n'a pas de description, sans toucher à ses catégories ni l'annoncer à nouveau.
     *
     * @param int    $passId      identifiant rendu par start_pass
     * @param int    $linkId      identifiant rendu par list_eligible_links
     * @param string $description une phrase courte en français qui dit ce que le lien apporte
     *
     * @return array{applied: bool, journal: list<array{type: string, label: string, detail: string|null, at: string}>}
     */
    #[McpTool(name: 'describe_link')]
    public function describe(int $passId, int $linkId, string $description): array
    {
        $pass = $this->passes->open($passId);
        $before = \count($pass->getEntries());
        $applied = $this->linkCurator->complete($pass, $this->link($linkId), [], $description);

        return McpPasses::outcome($pass, $before, $applied);
    }

    /**
     * Renomme une catégorie, y compris celle d'un membre, sans annonce. Un nom déjà pris appelle une fusion.
     *
     * @param int    $passId     identifiant rendu par start_pass
     * @param int    $categoryId identifiant rendu par list_categories
     * @param string $name       nouveau nom, formulé comme un besoin, 60 caractères au plus
     *
     * @return array{applied: bool, journal: list<array{type: string, label: string, detail: string|null, at: string}>}
     */
    #[McpTool(name: 'rename_category')]
    public function rename(int $passId, int $categoryId, string $name): array
    {
        $pass = $this->passes->open($passId);
        $before = \count($pass->getEntries());
        $applied = $this->categoryCurator->rename($pass, $this->category($categoryId), $name);

        return McpPasses::outcome($pass, $before, $applied);
    }

    /**
     * Fusionne deux quasi-doublons, définitivement : liens et sources suivies de la catégorie absorbée passent dans
     * la cible, sans qu'aucun lien gagne de catégorie, puis la catégorie absorbée disparaît. Trois fusions au plus sur
     * 24 h, tous passages confondus : au-delà, elles sont refusées, et les plus évidentes doivent donc passer en premier.
     *
     * @param int $passId     identifiant rendu par start_pass
     * @param int $absorbedId catégorie qui disparaît
     * @param int $targetId   catégorie qui reçoit les liens
     *
     * @return array{applied: bool, journal: list<array{type: string, label: string, detail: string|null, at: string}>}
     */
    #[McpTool(name: 'merge_categories')]
    public function merge(int $passId, int $absorbedId, int $targetId): array
    {
        $pass = $this->passes->open($passId);
        $before = \count($pass->getEntries());
        $applied = $this->categoryCurator->merge($pass, $this->category($absorbedId), $this->category($targetId));

        return McpPasses::outcome($pass, $before, $applied);
    }

    /**
     * Supprime une catégorie vide : sans lien ni source suivie (« linkCount » à 0 dans list_categories). Une
     * catégorie qui porte encore des liens se fusionne.
     *
     * @param int $passId     identifiant rendu par start_pass
     * @param int $categoryId identifiant rendu par list_categories
     *
     * @return array{applied: bool, journal: list<array{type: string, label: string, detail: string|null, at: string}>}
     */
    #[McpTool(name: 'delete_category')]
    public function deleteCategory(int $passId, int $categoryId): array
    {
        $pass = $this->passes->open($passId);
        $before = \count($pass->getEntries());
        $applied = $this->categoryCurator->delete($pass, $this->category($categoryId));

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

    private function category(int $categoryId): Category
    {
        return (
            $this->categoryRepository->find($categoryId) ?? throw new ToolCallException(\sprintf(
                'Catégorie #%d introuvable.',
                $categoryId,
            ))
        );
    }
}
