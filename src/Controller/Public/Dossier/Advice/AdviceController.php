<?php

declare(strict_types=1);

namespace Shared\Controller\Public\Dossier\Advice;

use Huluti\BreadcrumbsBundle\Model\Breadcrumbs;
use Shared\Domain\Publication\Attachment\ViewModel\AttachmentViewFactory;
use Shared\Domain\Publication\Dossier\FileProvider\DossierFileType;
use Shared\Domain\Publication\Dossier\NoticeNotPublic\NoticeNotPublic;
use Shared\Domain\Publication\Dossier\NoticeNotPublic\ViewModel\NoticeNotPublicViewFactory;
use Shared\Domain\Publication\Dossier\Type\Advice\Advice;
use Shared\Domain\Publication\Dossier\Type\Advice\AdviceAttachment;
use Shared\Domain\Publication\Dossier\Type\Advice\AdviceMainDocument;
use Shared\Domain\Publication\Dossier\Type\Advice\AdviceMainDocumentRepository;
use Shared\Domain\Publication\Dossier\Type\Advice\ViewModel\AdviceViewFactory;
use Shared\Domain\Publication\Dossier\ViewModel\DossierFileViewFactory;
use Shared\Domain\Publication\MainDocument\AbstractMainDocument;
use Shared\Domain\Publication\MainDocument\ViewModel\MainDocumentViewFactory;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\HttpKernel\Attribute\ValueResolver;
use Symfony\Component\Routing\Attribute\Route;

class AdviceController extends AbstractController
{
    public const string ROUTE_NAME_DETAIL = 'app_advice_detail';
    public const string ROUTE_NAME_DOCUMENT_DETAIL = 'app_advice_document_detail';
    public const string ROUTE_NAME_ATTACHMENT_DETAIL = 'app_advice_attachment_detail';
    public const string ROUTE_NAME_NOTICE_NOT_PUBLIC_DETAIL = 'app_advice_notice_not_public_detail';

    public function __construct(
        private readonly AdviceViewFactory $viewFactory,
        private readonly AdviceMainDocumentRepository $adviceMainDocumentRepository,
        private readonly AttachmentViewFactory $attachmentViewFactory,
        private readonly MainDocumentViewFactory $mainDocumentViewFactory,
        private readonly NoticeNotPublicViewFactory $noticeNotPublicViewFactory,
        private readonly DossierFileViewFactory $dossierFileViewFactory,
    ) {
    }

    #[Cache(maxage: 600, public: true, mustRevalidate: true)]
    #[Route('/advies/{documentPrefix}/{dossierNumber}', self::ROUTE_NAME_DETAIL, methods: ['GET'])]
    public function detail(
        #[ValueResolver('dossierWithAccessCheck')] Advice $advice,
        Breadcrumbs $breadcrumbs,
        string $documentPrefix,
    ): Response {
        $breadcrumbs->addRouteItem('global.home', 'app_home');
        $breadcrumbs->addItem($advice->getType()->getTranslationKey());

        $parameters = [
            'dossier' => $this->viewFactory->make($advice),
            'attachments' => $this->attachmentViewFactory->makeCollection($advice),
        ];

        $document = $this->adviceMainDocumentRepository->findForDossierByPrefixAndDossierNumber($documentPrefix, $advice->getDossierNumber());
        $noticeNotPublic = $advice->getNoticeNotPublic();

        if (! $document instanceof AbstractMainDocument && ! $noticeNotPublic instanceof NoticeNotPublic) {
            throw $this->createNotFoundException();
        }

        if ($document instanceof AbstractMainDocument) {
            $parameters['document'] = $this->mainDocumentViewFactory->make($advice, $document);
            $parameters['noticeNotPublic'] = null;
        } else {
            $parameters['document'] = null;
            $parameters['noticeNotPublic'] = $this->noticeNotPublicViewFactory->make($advice);
        }

        return $this->render('public/dossier/advice/details.html.twig', $parameters);
    }

    #[Cache(maxage: 600, public: true, mustRevalidate: true)]
    #[Route(
        '/advies/{documentPrefix}/{dossierNumber}/document',
        self::ROUTE_NAME_DOCUMENT_DETAIL,
        methods: ['GET'],
    )]
    public function documentDetail(
        #[ValueResolver('dossierWithAccessCheck')] Advice $advice,
        #[MapEntity(expr: 'repository.findForDossierByPrefixAndDossierNumber(documentPrefix, dossierNumber)')]
        AdviceMainDocument $document,
        Breadcrumbs $breadcrumbs,
    ): Response {
        $breadcrumbs->addRouteItem('global.home', 'app_home');
        $breadcrumbs->addRouteItem($advice->getType()->getTranslationKey(), 'app_advice_detail', [
            'documentPrefix' => $advice->getDocumentPrefix(),
            'dossierNumber' => $advice->getDossierNumber(),
        ]);
        $breadcrumbs->addItem('public.global.main_document');

        return $this->render('public/dossier/advice/document.html.twig', [
            'dossier' => $this->viewFactory->make($advice),
            'attachments' => $this->attachmentViewFactory->makeCollection($advice),
            'document' => $this->mainDocumentViewFactory->make($advice, $document),
            'file' => $this->dossierFileViewFactory->make(
                $advice,
                $document,
                DossierFileType::MAIN_DOCUMENT,
            ),
        ]);
    }

    #[Cache(maxage: 600, public: true, mustRevalidate: true)]
    #[Route(
        '/advies/{documentPrefix}/{dossierNumber}/bijlage/{attachmentId}',
        self::ROUTE_NAME_ATTACHMENT_DETAIL,
        methods: ['GET'],
    )]
    public function attachmentDetail(
        #[ValueResolver('dossierWithAccessCheck')] Advice $advice,
        #[MapEntity(expr: 'repository.findForDossierByPrefixAndDossierNumber(documentPrefix, dossierNumber, attachmentId)')]
        AdviceAttachment $attachment,
        Breadcrumbs $breadcrumbs,
    ): Response {
        $breadcrumbs->addRouteItem('global.home', 'app_home');
        $breadcrumbs->addRouteItem($advice->getType()->getTranslationKey(), 'app_advice_detail', [
            'documentPrefix' => $advice->getDocumentPrefix(),
            'dossierNumber' => $advice->getDossierNumber(),
        ]);
        $breadcrumbs->addItem('public.global.attachment');

        return $this->render('public/dossier/advice/attachment.html.twig', [
            'dossier' => $this->viewFactory->make($advice),
            'attachments' => $this->attachmentViewFactory->makeCollection($advice),
            'attachment' => $this->attachmentViewFactory->make($advice, $attachment),
            'file' => $this->dossierFileViewFactory->make(
                $advice,
                $attachment,
                DossierFileType::ATTACHMENT,
            ),
        ]);
    }

    #[Cache(maxage: 600, public: true, mustRevalidate: true)]
    #[Route(
        '/advies/{documentPrefix}/{dossierNumber}/mededeling-niet-openbaar',
        self::ROUTE_NAME_NOTICE_NOT_PUBLIC_DETAIL,
        methods: ['GET'],
    )]
    public function noticeNotPublicDetail(
        #[ValueResolver('dossierWithAccessCheck')] Advice $advice,
        Breadcrumbs $breadcrumbs,
    ): Response {
        if (! $advice->getNoticeNotPublic() instanceof NoticeNotPublic) {
            throw $this->createNotFoundException();
        }

        $breadcrumbs->addRouteItem('global.home', 'app_home');
        $breadcrumbs->addRouteItem($advice->getType()->getTranslationKey(), 'app_advice_detail', [
            'documentPrefix' => $advice->getDocumentPrefix(),
            'dossierNumber' => $advice->getDossierNumber(),
        ]);
        $breadcrumbs->addItem('global.dossiers.notice_not_public');

        return $this->render('public/dossier/advice/notice-not-public.html.twig', [
            'dossier' => $this->viewFactory->make($advice),
            'noticeNotPublic' => $this->noticeNotPublicViewFactory->make($advice),
        ]);
    }
}
