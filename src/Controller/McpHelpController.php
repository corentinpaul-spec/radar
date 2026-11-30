<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Documentation de l'accès MCP, lisible par tout membre. Hors de `/mcp` : ce préfixe relève du pare-feu à jeton
 * et de l'`access_control` réservé à l'admin permanent.
 */
final class McpHelpController extends AbstractController
{
    #[Route(path: '/aide/mcp', name: 'app_mcp_help', methods: ['GET'])]
    public function index(#[Autowire(env: 'RADAR_MCP_TOKEN'), \SensitiveParameter] string $mcpToken): Response
    {
        return $this->render('mcp_help/index.html.twig', [
            'tokenConfigured' => '' !== $mcpToken,
        ]);
    }
}
