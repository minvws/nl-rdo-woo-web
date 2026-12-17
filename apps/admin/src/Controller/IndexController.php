<?php

declare(strict_types=1);

namespace Admin\Controller;

use Shared\Domain\Content\Page\ContentPage;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class IndexController extends AbstractController
{
    public const string ROUTE_NAME_INDEX = 'app_admin_index';

    #[Route('/balie', self::ROUTE_NAME_INDEX, methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/index.html.twig');
    }

    public function contentPage(
        #[MapEntity(mapping: ['slug' => 'slug'])] ContentPage $contentPage,
    ): Response {
        return $this->render('admin/content-page/render.html.twig', [
            'page' => $contentPage,
        ]);
    }
}
