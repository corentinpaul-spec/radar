<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Enum\Type\AiPassEntryType;
use App\Enum\Type\AiPassTrigger;
use App\Service\AiPassJournal;
use Mcp\Capability\Attribute\McpTool;

/** Ouverture et clôture d'un passage de Claude Code, inscrit au journal de Radar comme un passage de l'IA. */
final readonly class PassTools
{
    public function __construct(
        private AiPassJournal $journal,
        private McpPasses $passes,
    ) {}

    /**
     * Ouvre un passage de curation. Chaque outil d'écriture exige son identifiant ; fermez-le avec finish_pass.
     * Radar applique ses règles : il ne classe que les liens « à classer » (une à trois catégories, de préférence
     * existantes, sinon une catégorie-besoin formulée avec un verbe à l'infinitif), ne décrit que les liens sans
     * description (une phrase courte en français). Pour relire tout le stock : list_links, puis reclassify_link (erreurs
     * nettes de classement), redescribe_link (descriptions de l'IA seulement) et delete_category (catégories vides).
     * Seul classify_link annonce un lien, à son premier classement : rien d'autre n'annonce ni ne réannonce.
     *
     * @return array{passId: int}
     */
    #[McpTool(name: 'start_pass')]
    public function start(): array
    {
        return ['passId' => (int) $this->journal->start(AiPassTrigger::Mcp)->getId()];
    }

    /**
     * Clôt le passage et rend le bilan de ses opérations.
     *
     * @param int $passId identifiant rendu par start_pass
     *
     * @return array<string, int>
     */
    #[McpTool(name: 'finish_pass')]
    public function finish(int $passId): array
    {
        $pass = $this->passes->open($passId);
        $this->journal->finish($pass);

        $counts = [];
        foreach (AiPassEntryType::cases() as $type) {
            $counts[$type->value] = $pass->countEntries($type);
        }

        return $counts;
    }
}
