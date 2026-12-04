<?php

declare(strict_types=1);

namespace App\Controller;

use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Rapports de violation de la politique `Report-Only` (SecurityHeadersListener), envoyés par le navigateur d'un membre
 * connecté : seuls quelques champs, tronqués, sont journalisés sur le canal `csp`, jamais le corps entier.
 */
final class CspReportController extends AbstractController
{
    private const array FIELDS = [
        'directive' => 'violated-directive',
        'blocked' => 'blocked-uri',
        'document' => 'document-uri',
        'source' => 'source-file',
    ];

    #[Route(path: '/csp-report', name: 'app_csp_report', methods: ['POST'])]
    public function report(
        Request $request,
        #[Autowire(service: 'monolog.logger.csp')]
        LoggerInterface $logger,
    ): Response {
        try {
            $body = $request->toArray();
        } catch (JsonException) {
            $body = [];
        }
        $report = is_array($body['csp-report'] ?? null) ? $body['csp-report'] : [];

        $context = [];
        foreach (self::FIELDS as $key => $field) {
            $context[$key] = self::truncate($report[$field] ?? null);
        }

        $logger->warning('Violation CSP : {directive} bloque {blocked}', $context);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    private static function truncate(mixed $value): ?string
    {
        return is_scalar($value) ? mb_substr((string) $value, start: 0, length: 200) : null;
    }
}
