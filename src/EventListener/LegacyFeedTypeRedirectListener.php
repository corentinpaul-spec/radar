<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * « Sources suivies » était un type du filtre (`type=rss`) avant de devenir la famille « Flux RSS » : les adresses
 * enregistrées sont redirigées plutôt que de tomber en 404 à la lecture du type. Intervient après le routeur.
 */
final readonly class LegacyFeedTypeRedirectListener
{
    private const array ROUTES = ['app_page', 'app_category_show'];

    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
    ) {}

    #[AsEventListener(event: KernelEvents::REQUEST)]
    public function redirect(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (
            !$event->isMainRequest()
            || 'rss' !== $request->query->get('type')
            || !\in_array($request->attributes->get('_route'), self::ROUTES, strict: true)
        ) {
            return;
        }

        /** @var array<string, mixed> $routeParams */
        $routeParams = $request->attributes->get('_route_params', []);
        $query = $request->query->all();
        unset($query['type']);
        $query['famille'] = 'rss';

        $event->setResponse(
            new RedirectResponse(
                $this->urlGenerator->generate((string) $request->attributes->get('_route'), $routeParams + $query),
                RedirectResponse::HTTP_MOVED_PERMANENTLY,
            ),
        );
    }
}
