<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Category;
use App\Repository\LinkRepository;
use App\Search\FeedQuery;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

final class CategoryController extends AbstractController
{
    public function __construct(
        private readonly LinkRepository $linkRepository,
    ) {}

    #[Route(path: '/categories/{id}', name: 'app_category_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Category $category, #[MapQueryString] FeedQuery $query = new FeedQuery()): Response
    {
        $links = $this->linkRepository->findFiltered($query->filter([$category]), $query->page);
        if ($links->getPageNumber() > 1 && 0 === $links->count()) {
            throw $this->createNotFoundException();
        }

        return $this->render('category/show.html.twig', [
            'category' => $category,
            'links' => $links,
            'q' => $query->q,
            'page' => $query->page,
            'teams' => $query->team,
            'types' => $query->type,
            'families' => $query->family,
            'sort' => $query->sort,
        ]);
    }
}
