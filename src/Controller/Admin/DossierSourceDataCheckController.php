<?php

declare(strict_types=1);

namespace Shared\Controller\Admin;

use Huluti\BreadcrumbsBundle\Model\Breadcrumbs;
use Shared\Domain\Publication\Dossier\DossierRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DossierSourceDataCheckController extends AbstractController
{
    public const string ROUTE_NAME_DOSSIER_SOURCE_DATA_CHECK = 'app_admin_dossier_source_data_check';

    private const int ROW_LIMIT = 100;

    public function __construct(private readonly DossierRepository $dossierRepository)
    {
    }

    #[Route('/balie/data-checks/dossier-source-data', self::ROUTE_NAME_DOSSIER_SOURCE_DATA_CHECK, methods: ['GET'])]
    #[IsGranted('AuthMatrix.data_check.read')]
    public function index(Breadcrumbs $breadcrumbs): Response
    {
        $breadcrumbs->addRouteItem('admin.data_checks.manage', 'app_admin_data_checks');
        $breadcrumbs->addItem('Dossier brondata controle');

        return $this->render('admin/dossier-source-data-check/index.html.twig', [
            'checks' => [
                [
                    'title' => 'Geen onderwerp',
                    'description' => 'Het dossier is niet gekoppeld aan een onderwerp.',
                    'total' => $this->dossierRepository->countDossiersWithoutSubject(),
                    'rows' => $this->dossierRepository->getDossiersWithoutSubject(self::ROW_LIMIT),
                ],
            ],
            'row_limit' => self::ROW_LIMIT,
        ]);
    }
}
