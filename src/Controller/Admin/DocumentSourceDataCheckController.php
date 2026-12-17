<?php

declare(strict_types=1);

namespace Shared\Controller\Admin;

use Huluti\BreadcrumbsBundle\Model\Breadcrumbs;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\DocumentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DocumentSourceDataCheckController extends AbstractController
{
    public const string ROUTE_NAME_DOCUMENT_SOURCE_DATA_CHECK = 'app_admin_document_source_data_check';

    private const int ROW_LIMIT = 100;

    public function __construct(private readonly DocumentRepository $documentRepository)
    {
    }

    #[Route('/balie/data-checks/document-source-data', self::ROUTE_NAME_DOCUMENT_SOURCE_DATA_CHECK, methods: ['GET'])]
    #[IsGranted('AuthMatrix.data_check.read')]
    public function index(Breadcrumbs $breadcrumbs): Response
    {
        $breadcrumbs->addRouteItem('admin.data_checks.manage', 'app_admin_data_checks');
        $breadcrumbs->addItem('Document brondata controle');

        return $this->render('admin/document-source-data-check/index.html.twig', [
            'checks' => [
                [
                    'title' => 'Geen bestandsnaam',
                    'description' => 'De bestandsnaam van het document is leeg.',
                    'total' => $this->documentRepository->countDocumentsWithoutFileName(),
                    'rows' => $this->documentRepository->getDocumentsWithoutFileName(self::ROW_LIMIT),
                ],
                [
                    'title' => 'Geen documentdatum',
                    'description' => 'De documentdatum van het document is leeg.',
                    'total' => $this->documentRepository->countDocumentsWithoutDocumentDate(),
                    'rows' => $this->documentRepository->getDocumentsWithoutDocumentDate(self::ROW_LIMIT),
                ],
            ],
            'row_limit' => self::ROW_LIMIT,
        ]);
    }
}
