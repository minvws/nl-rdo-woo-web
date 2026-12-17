<?php

declare(strict_types=1);

namespace Shared\Controller\Admin;

use Huluti\BreadcrumbsBundle\Model\Breadcrumbs;
use Shared\Domain\Organisation\OrganisationRepository;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\DocumentRepository;
use Shared\Domain\Publication\Subject\SubjectRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class CaseCheckController extends AbstractController
{
    public const string ROUTE_NAME_CASE_CHECK = 'app_admin_case_check';

    private const int ROW_LIMIT = 100;

    public function __construct(
        private readonly DocumentRepository $documentRepository,
        private readonly OrganisationRepository $organisationRepository,
        private readonly SubjectRepository $subjectRepository,
    ) {
    }

    #[Route('/balie/data-checks/case', self::ROUTE_NAME_CASE_CHECK, methods: ['GET'])]
    #[IsGranted('AuthMatrix.data_check.read')]
    public function index(Breadcrumbs $breadcrumbs): Response
    {
        $breadcrumbs->addRouteItem('admin.data_checks.manage', 'app_admin_data_checks');
        $breadcrumbs->addItem('Hoofdlettercontrole');

        return $this->render('admin/case-check/index.html.twig', [
            'documents' => [
                'total' => $this->documentRepository->countDocumentsWithUnnormalizedDocumentId(),
                'rows' => $this->documentRepository->getDocumentsWithUnnormalizedDocumentId(self::ROW_LIMIT),
            ],
            'organisations' => [
                'total' => $this->organisationRepository->countOrganisationsWithUnnormalizedPrefix(),
                'rows' => $this->organisationRepository->getOrganisationsWithUnnormalizedPrefix(self::ROW_LIMIT),
            ],
            'subjects' => [
                'total' => $this->subjectRepository->countSubjectsWithUnnormalizedLandingPageSlug(),
                'rows' => $this->subjectRepository->getSubjectsWithUnnormalizedLandingPageSlug(self::ROW_LIMIT),
            ],
            'row_limit' => self::ROW_LIMIT,
        ]);
    }
}
