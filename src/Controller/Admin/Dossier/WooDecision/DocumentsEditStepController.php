<?php

declare(strict_types=1);

namespace Shared\Controller\Admin\Dossier\WooDecision;

use Huluti\BreadcrumbsBundle\Model\Breadcrumbs;
use RuntimeException;
use Shared\Domain\Publication\Dossier\Step\StepActionHelper;
use Shared\Domain\Publication\Dossier\Step\StepName;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\DocumentRepository;
use Shared\Domain\Publication\Dossier\Type\WooDecision\ProductionReport\ProductionReportDispatcher;
use Shared\Domain\Publication\Dossier\Type\WooDecision\ViewModel\ProductionReportStatus;
use Shared\Domain\Publication\Dossier\Type\WooDecision\WooDecision;
use Shared\Form\Dossier\WooDecision\InventoryType;
use Shared\Service\Uploader\UploadGroupId;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use function intval;
use function is_scalar;

class DocumentsEditStepController extends AbstractController
{
    public const string ROUTE_NAME_EDIT = 'app_admin_dossier_woodecision_documents_edit';
    public const string ROUTE_NAME_EDIT_INVENTORY_STATUS = 'app_admin_dossier_woodecision_documents_edit_inventory_status';
    public const string ROUTE_NAME_EDIT_REPLACE_INVENTORY = 'app_admin_dossier_woodecision_documents_edit_replace_inventory';

    public function __construct(
        private readonly StepActionHelper $stepHelper,
        private readonly DocumentRepository $documentRepository,
        private readonly DocumentsStepHelper $documentsHelper,
        private readonly ProductionReportDispatcher $dispatcher,
    ) {
    }

    #[Route(
        '/balie/dossier/woodecision/documents/edit/{documentPrefix}/{dossierNumber}',
        self::ROUTE_NAME_EDIT,
        methods: ['GET', 'POST'],
    )]
    #[IsGranted('AuthMatrix.document.read', subject: 'dossier')]
    public function edit(
        #[MapEntity(mapping: ['documentPrefix' => 'documentPrefix', 'dossierNumber' => 'dossierNumber'])] WooDecision $dossier,
        Request $request,
        Breadcrumbs $breadcrumbs,
    ): Response {
        $wizardStatus = $this->stepHelper->getWizardStatus($dossier, StepName::DOCUMENTS);
        if (! $dossier->isCreatedByApi() && ! $wizardStatus->isCurrentStepAccessibleInEditMode()) {
            return $this->stepHelper->redirectToDossier($dossier);
        }

        $query = $this->documentRepository->getDossierDocumentsForPaginationQuery($dossier);

        $pagination = $this->stepHelper->getPaginator(
            $query,
            $request->query->getInt('page', 1),
        );

        $this->stepHelper->addDossierToBreadcrumbs($breadcrumbs, $dossier, 'admin.dossiers.woo-decision.step.documents');

        $dataPath = null;
        if ($dossier->getProcessRun()?->isNotFinal()) {
            $dataPath = 'app_admin_dossier_woodecision_documents_edit_inventory_status';
        }

        return $this->render('admin/dossier/woo-decision/documents/edit.html.twig', [
            'breadcrumbs' => $breadcrumbs,
            'dossier' => $dossier,
            'workflowStatus' => $wizardStatus,
            'pagination' => $pagination,
            'dataPath' => $dataPath,
            'uploadGroupId' => UploadGroupId::WOO_DECISION_DOCUMENTS,
        ]);
    }

    #[Route(
        '/balie/dossier/woodecision/documents/edit/inventory-status/{documentPrefix}/{dossierNumber}',
        self::ROUTE_NAME_EDIT_INVENTORY_STATUS,
        methods: ['GET'],
    )]
    #[IsGranted('AuthMatrix.dossier.update', subject: 'dossier')]
    public function inventoryProcess(
        #[MapEntity(mapping: ['documentPrefix' => 'documentPrefix', 'dossierNumber' => 'dossierNumber'])] WooDecision $dossier,
    ): Response {
        $wizardStatus = $this->stepHelper->getWizardStatus($dossier, StepName::DOCUMENTS);
        if (! $wizardStatus->isCurrentStepAccessibleInEditMode()) {
            throw $this->createAccessDeniedException();
        }

        return $this->documentsHelper->getProductionReportProcessResponse($dossier);
    }

    #[Route(
        '/balie/dossier/woodecision/documents/edit/replace-inventory/{documentPrefix}/{dossierNumber}',
        self::ROUTE_NAME_EDIT_REPLACE_INVENTORY,
        methods: ['GET', 'POST'],
    )]
    #[IsGranted('AuthMatrix.dossier.update', subject: 'dossier')]
    public function replaceInventory(
        #[MapEntity(mapping: ['documentPrefix' => 'documentPrefix', 'dossierNumber' => 'dossierNumber'])] WooDecision $dossier,
        Request $request,
        Breadcrumbs $breadcrumbs,
    ): Response {
        $wizardStatus = $this->stepHelper->getWizardStatus($dossier, StepName::DOCUMENTS);
        if (! $wizardStatus->isCurrentStepAccessibleInEditMode()) {
            return $this->stepHelper->redirectToDossier($dossier);
        }

        $form = $this->createForm(InventoryType::class, $dossier);
        $form->handleRequest($request);

        if ($this->stepHelper->isFormCancelled($form)) {
            return $this->redirectToRoute(
                'app_admin_dossier_woodecision_documents_edit',
                ['documentPrefix' => $dossier->getDocumentPrefix(), 'dossierNumber' => $dossier->getDossierNumber()],
            );
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $uploadedFile = $form->get('inventory')->getData();
            if (! $uploadedFile instanceof UploadedFile) {
                throw new RuntimeException('Missing inventory uploadfile');
            }

            $this->dispatcher->dispatchInitiateProductionReportUpdateCommand($dossier, $uploadedFile);
        }

        $confirm = $request->query->get('confirm');
        if (is_scalar($confirm) && intval($confirm) === 1) {
            $this->dispatcher->dispatchConfirmProductionReportUpdateCommand($dossier);
        }

        $reject = $request->query->get('reject');
        if (is_scalar($reject) && intval($reject) === 1) {
            $this->dispatcher->dispatchRejectProductionReportUpdateCommand($dossier);

            return $this->redirectToRoute(
                'app_admin_dossier_woodecision_documents_edit',
                ['documentPrefix' => $dossier->getDocumentPrefix(), 'dossierNumber' => $dossier->getDossierNumber()],
            );
        }

        $processRun = $this->documentsHelper->mapProcessRunToForm($dossier, $form);

        $dataPath = null;
        if ($processRun?->isNotFinal()) {
            $dataPath = 'app_admin_dossier_woodecision_documents_edit_inventory_status';
        }

        $this->stepHelper->addDossierToBreadcrumbs($breadcrumbs, $dossier);
        $breadcrumbs->addRouteItem(
            'admin.dossiers.woo-decision.step.documents',
            'app_admin_dossier_woodecision_documents_edit',
            ['documentPrefix' => $dossier->getDocumentPrefix(), 'dossierNumber' => $dossier->getDossierNumber()],
        );
        $breadcrumbs->addItem('admin.dossiers.woo-decision.step.replace_inventory');

        return $this->render('admin/dossier/woo-decision/documents/replace-inventory.html.twig', [
            'breadcrumbs' => $breadcrumbs,
            'dossier' => $dossier,
            'processRun' => $processRun,
            'workflowStatus' => $wizardStatus,
            'inventoryForm' => $form,
            'inventoryStatus' => new ProductionReportStatus($dossier),
            'dataPath' => $dataPath,
        ]);
    }
}
