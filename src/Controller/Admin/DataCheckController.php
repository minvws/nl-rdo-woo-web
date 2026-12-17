<?php

declare(strict_types=1);

namespace Shared\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DataCheckController extends AbstractController
{
    public const string ROUTE_NAME_DATA_CHECKS = 'app_admin_data_checks';

    #[Route('/balie/data-checks', self::ROUTE_NAME_DATA_CHECKS, methods: ['GET'])]
    #[IsGranted('AuthMatrix.data_check.read')]
    public function index(): Response
    {
        return $this->render('admin/data-check/index.html.twig');
    }
}
