<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\RunAiPass;
use App\Service\AiPassRunner;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

/**
 * Jamais de nouvelle tentative : le passage est déjà clos en échec, et le relancer paierait l'IA une seconde fois.
 * Les liens restants sont repris au passage suivant.
 */
#[AsMessageHandler]
final readonly class RunAiPassHandler
{
    public function __construct(
        private AiPassRunner $runner,
    ) {}

    public function __invoke(RunAiPass $message): void
    {
        try {
            $this->runner->run($message->trigger, $message->queuedPassId);
        } catch (\Throwable $exception) {
            throw new UnrecoverableMessageHandlingException($exception->getMessage(), previous: $exception);
        }
    }
}
