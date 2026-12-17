<?php

declare(strict_types=1);

namespace Shared\Controller\Admin\Dossier;

use Huluti\BreadcrumbsBundle\Model\Breadcrumbs;
use Shared\ApplicationId;
use Shared\Domain\Publication\Dossier\AbstractDossier;
use Shared\Domain\Publication\Dossier\DossierUrlGenerator;
use Shared\Domain\Publication\Dossier\Step\StepActionHelper;
use Shared\Domain\Publication\MainDocument\AbstractMainDocument;
use Shared\Domain\Publication\MainDocument\EntityWithMainDocument;
use Shared\Domain\Publication\MainDocument\ViewModel\MainDocumentViewFactory;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Twig\Environment;

class MainDocumentController extends AbstractController
{
    public const string ROUTE_NAME_DOSSIER_MAIN_DOCUMENT = 'app_admin_dossier_main_document';

    public function __construct(
        private readonly StepActionHelper $stepActionHelper,
        private readonly MainDocumentViewFactory $mainDocumentViewFactory,
        private readonly DossierUrlGenerator $dossierUrlGenerator,
        private readonly Environment $twig,
    ) {
    }

    #[Route(
        '/balie/dossier/main-document/summary/{documentPrefix}/{dossierNumber}',
        self::ROUTE_NAME_DOSSIER_MAIN_DOCUMENT,
        methods: ['GET'],
    )]
    #[IsGranted('AuthMatrix.dossier.read', subject: 'dossier')]
    public function mainDocument(
        Breadcrumbs $breadcrumbs,
        #[MapEntity(
            class: AbstractDossier::class,
            mapping: ['documentPrefix' => 'documentPrefix', 'dossierNumber' => 'dossierNumber'],
        )]
        AbstractDossier $dossier,
    ): Response {
        if (! $dossier instanceof EntityWithMainDocument) {
            throw $this->createNotFoundException();
        }

        $mainDocument = $dossier->getMainDocument();
        if (! $mainDocument instanceof AbstractMainDocument) {
            throw $this->createNotFoundException();
        }

        $this->stepActionHelper->addDossierToBreadcrumbs($breadcrumbs, $dossier, 'admin.dossiers.main_document.title');

        return $this->render($this->resolveTemplate($dossier), [
            'dossier' => $dossier,
            'mainDocument' => $this->mainDocumentViewFactory->make($dossier, $mainDocument, ApplicationId::ADMIN),
            'publicUrl' => $dossier->getStatus()->isPublished()
                ? $this->dossierUrlGenerator->documentDetailUrl($dossier)->toString()
                : null,
            'breadcrumbs' => $breadcrumbs,
        ]);
    }

    private function resolveTemplate(AbstractDossier $dossier): string
    {
        $typeTemplate = 'admin/dossier/' . $dossier->getType()->value . '/main-document/details.html.twig';

        return $this->twig->getLoader()->exists($typeTemplate)
            ? $typeTemplate
            : 'admin/dossier/shared/main-document/details.html.twig';
    }
}
