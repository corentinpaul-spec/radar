<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Anciennes adresses du fil, redirigées plutôt que de tomber en 404 à la lecture des filtres. Intervient après le routeur.
 * - Les filtres ne prenaient qu'une valeur (`type=github`) avant d'en prendre plusieurs (`type[]=github`).
 * - « Sources suivies » était un type du filtre (`type=rss`) avant de devenir la famille « Flux RSS ».
 */
final readonly class LegacyFeedQueryRedirectListener
{
    private const array ROUTES = ['app_page', 'app_category_show'];

    private const array LIST_PARAMETERS = ['team', 'categorie', 'type', 'famille'];

    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
    ) {}

    #[AsEventListener(event: KernelEvents::REQUEST)]
    public function redirect(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !\in_array($request->attributes->get('_route'), self::ROUTES, strict: true)) {
            return;
        }

        $query = $request->query->all();
        if ('rss' === ($query['type'] ?? null)) {
            unset($query['type']);
            $query['famille'] = 'rss';
        }

        $legacy = false;
        foreach (self::LIST_PARAMETERS as $name) {
            if (!\array_key_exists($name, $query) || \is_array($query[$name])) {
                continue;
            }

            $query[$name] = [$query[$name]];
            $legacy = true;
        }

        if (!$legacy) {
            return;
        }

        /** @var array<string, mixed> $routeParams */
        $routeParams = $request->attributes->get('_route_params', []);
        $event->setResponse(
            new RedirectResponse(
                $this->urlGenerator->generate((string) $request->attributes->get('_route'), $routeParams + $query),
                RedirectResponse::HTTP_MOVED_PERMANENTLY,
            ),
        );
    }
}
