<?php

declare(strict_types=1);

namespace Shared\Controller\Admin\Dossier;

use Huluti\BreadcrumbsBundle\Model\Breadcrumbs;
use Shared\ApplicationId;
use Shared\Domain\Publication\Attachment\Entity\AbstractAttachment;
use Shared\Domain\Publication\Attachment\Entity\EntityWithAttachments;
use Shared\Domain\Publication\Attachment\ViewModel\AttachmentViewFactory;
use Shared\Domain\Publication\Dossier\AbstractDossier;
use Shared\Domain\Publication\Dossier\DossierUrlGenerator;
use Shared\Domain\Publication\Dossier\Step\StepActionHelper;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AttachmentController extends AbstractController
{
    public const string ROUTE_NAME_DOSSIER_ATTACHMENT = 'app_admin_dossier_attachment';

    public function __construct(
        private readonly StepActionHelper $stepActionHelper,
        private readonly AttachmentViewFactory $attachmentViewFactory,
        private readonly DossierUrlGenerator $dossierUrlGenerator,
    ) {
    }

    #[Route(
        '/balie/dossier/attachment/summary/{documentPrefix}/{dossierNumber}/{attachmentId}',
        self::ROUTE_NAME_DOSSIER_ATTACHMENT,
        methods: ['GET'],
    )]
    #[IsGranted('AuthMatrix.dossier.read', subject: 'dossier')]
    public function attachment(
        Breadcrumbs $breadcrumbs,
        #[MapEntity(
            class: AbstractDossier::class,
            mapping: ['documentPrefix' => 'documentPrefix', 'dossierNumber' => 'dossierNumber'],
        )]
        AbstractDossier $dossier,
        #[MapEntity(mapping: ['attachmentId' => 'id'])] AbstractAttachment $attachment,
    ): Response {
        if (! $dossier instanceof EntityWithAttachments || $attachment->getDossier() !== $dossier) {
            throw $this->createNotFoundException();
        }

        $this->stepActionHelper->addDossierToBreadcrumbs($breadcrumbs, $dossier, 'admin.dossiers.attachment.title');

        return $this->render('admin/dossier/shared/attachment/details.html.twig', [
            'dossier' => $dossier,
            'attachment' => $this->attachmentViewFactory->make($dossier, $attachment, ApplicationId::ADMIN),
            'canWithdraw' => $attachment->canWithdraw(),
            'publicUrl' => $dossier->getStatus()->isPublished()
                ? $this->dossierUrlGenerator->attachmentDetailUrl($dossier, $attachment->getId())->toString()
                : null,
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
