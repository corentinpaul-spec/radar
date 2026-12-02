<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Link;
use App\Enum\Type\AdminLinkSort;
use App\Enum\Type\DescriptionOrigin;
use App\Enum\Type\LinkOrigin;
use App\Enum\Type\SourceType;
use App\Exception\InvalidFilterException;
use App\Exception\LinkNotReadyException;
use App\Exception\LinkUnclassifiedException;
use App\Exception\NoAnnouncementChannelException;
use App\Repository\AdminLinkRepository;
use App\Search\AdminLinkFilter;
use App\Security\AdminVoter;
use App\Service\LinkBulkRemover;
use App\Service\LinkManager;
use App\Twig\LinkExtension;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(AdminVoter::ADMIN)]
#[Route(path: '/admin/liens')]
final class AdminLinkController extends AbstractController
{
    public function __construct(
        private readonly LinkExtension $linkExtension,
    ) {}

    #[Route(path: '', name: 'app_admin_link_index', methods: ['GET'])]
    #[IsGranted(AdminVoter::PERMANENT_ADMIN)]
    public function index(
        Request $request,
        AdminLinkRepository $adminLinkRepository,
        #[MapQueryParameter(options: ['min_range' => 1])]
        int $page = 1,
    ): Response {
        try {
            $filter = AdminLinkFilter::fromQuery($request->query);
        } catch (InvalidFilterException) {
            throw $this->createNotFoundException();
        }

        $links = $adminLinkRepository->findFiltered($filter, $page);
        if ($links->getPageNumber() > 1 && 0 === $links->count()) {
            throw $this->createNotFoundException();
        }

        return $this->render('admin_link/index.html.twig', [
            'links' => $links,
            'filter' => $filter,
            'descriptionOrigins' => DescriptionOrigin::cases(),
            'origins' => LinkOrigin::cases(),
            'sourceTypes' => SourceType::cases(),
            'sorts' => AdminLinkSort::cases(),
        ]);
    }

    #[Route(path: '/suppression', name: 'app_admin_link_remove_many_confirm', methods: ['GET'])]
    #[IsGranted(AdminVoter::PERMANENT_ADMIN)]
    public function confirmRemoveMany(Request $request, AdminLinkRepository $adminLinkRepository): Response
    {
        $filter = $this->filterOrDefault($request->query);
        $links = $adminLinkRepository->findByIds($this->selectedIds($request->query));
        if ([] === $links) {
            $this->addFlash('error', 'Sélectionnez au moins un lien à supprimer.');

            return $this->redirectToRoute('app_admin_link_index', $filter->toQuery());
        }

        return $this->render('admin_link/remove_many.html.twig', ['links' => $links, 'filter' => $filter]);
    }

    #[Route(path: '/suppression', name: 'app_admin_link_remove_many', methods: ['POST'])]
    #[IsGranted(AdminVoter::PERMANENT_ADMIN)]
    #[IsCsrfTokenValid('links-remove')]
    public function removeMany(Request $request, LinkBulkRemover $bulkRemover): Response
    {
        $removed = $bulkRemover->remove($this->selectedIds($request->request));
        $this->addFlash('success', 1 === $removed ? '1 lien supprimé.' : sprintf('%d liens supprimés.', $removed));

        return $this->redirectToRoute('app_admin_link_index', $this->filterOrDefault($request->request)->toQuery());
    }

    #[Route(path: '/{id}', name: 'app_admin_link_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Link $link): Response
    {
        return $this->render('admin_link/show.html.twig', ['link' => $link]);
    }

    #[Route(
        path: '/{id}/relancer',
        name: 'app_admin_link_reannounce',
        requirements: ['id' => '\d+'],
        methods: ['POST'],
    )]
    #[IsCsrfTokenValid('link-reannounce')]
    public function reannounce(Link $link, LinkManager $linkManager): Response
    {
        try {
            $linkManager->reannounce($link);
            $this->addFlash('success', sprintf('Annonce de « %s » mise en file.', $this->linkExtension->title($link)));
        } catch (LinkNotReadyException|LinkUnclassifiedException|NoAnnouncementChannelException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_page');
    }

    #[Route(path: '/{id}/supprimer', name: 'app_admin_link_remove', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('link-remove')]
    public function remove(Link $link, LinkManager $linkManager): Response
    {
        $linkManager->remove($link);
        $this->addFlash('success', sprintf('Lien « %s » supprimé.', $this->linkExtension->title($link)));

        return $this->redirectToRoute('app_page');
    }

    /**
     * @template T of bool|float|int|null|string
     *
     * @param InputBag<T> $parameters
     *
     * @return list<int>
     */
    private function selectedIds(InputBag $parameters): array
    {
        $ids = array_values(array_map(static function (mixed $id): int {
            if (!is_string($id) || 1 !== preg_match('/^[1-9]\d*$/', $id)) {
                throw new BadRequestHttpException('Sélection invalide.');
            }

            return (int) $id;
        }, $parameters->all('ids')));

        if (count($ids) > AdminLinkRepository::PER_PAGE) {
            throw new BadRequestHttpException('Une sélection ne dépasse pas une page de liens.');
        }

        return $ids;
    }

    /**
     * Filtres de la liste d'où vient la sélection, oubliés s'ils sont invalides.
     *
     * @template T of bool|float|int|null|string
     *
     * @param InputBag<T> $parameters
     */
    private function filterOrDefault(InputBag $parameters): AdminLinkFilter
    {
        try {
            return AdminLinkFilter::fromQuery($parameters);
        } catch (InvalidFilterException) {
            return new AdminLinkFilter();
        }
    }
}
