<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Entity\AiPass;
use App\Enum\Type\AiPassTrigger;
use App\Repository\AiPassRepository;
use Mcp\Exception\ToolCallException;

/** Passage MCP visé par un outil d'écriture : il doit exister, venir de Claude Code et être encore ouvert. */
final readonly class McpPasses
{
    public function __construct(
        private AiPassRepository $passRepository,
    ) {}

    public function open(int $passId): AiPass
    {
        $pass = $this->passRepository->find($passId);
        if (null === $pass || AiPassTrigger::Mcp !== $pass->getTrigger()) {
            throw new ToolCallException(\sprintf('Passage #%d introuvable : ouvrez-en un avec start_pass.', $passId));
        }

        if (!$pass->isRunning()) {
            throw new ToolCallException(\sprintf('Passage #%d clos : ouvrez-en un autre avec start_pass.', $passId));
        }

        return $pass;
    }

    /**
     * @param int $before nombre d'entrées du journal avant l'opération
     *
     * @return array{applied: bool, journal: list<array{type: string, label: string, detail: string|null, at: string}>}
     */
    public static function outcome(AiPass $pass, int $before, bool $applied): array
    {
        return ['applied' => $applied, 'journal' => \array_slice($pass->getEntries(), $before)];
    }
}
