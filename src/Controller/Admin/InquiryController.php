<?php

declare(strict_types=1);

namespace Shared\Controller\Admin;

use Knp\Component\Pager\PaginatorInterface;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Inquiry\InquiryRepository;
use Shared\Form\Inquiry\InquiryLinkDocumentsFormType;
use Shared\Service\Inquiry\InquiryLinkImporter;
use Shared\Service\Security\Authorization\AuthorizationMatrix;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\SubmitButton;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Webmozart\Assert\Assert;

class InquiryController extends AbstractController
{
    public const string ROUTE_NAME_INQUIRIES = 'app_admin_inquiries';
    public const string ROUTE_NAME_INQUIRIES_LINK = 'app_admin_inquiries_link';
    public const string ROUTE_NAME_INQUIRIES_LINK_DOCUMENTS = 'app_admin_inquiries_link_documents';

    protected const int MAX_ITEMS_PER_PAGE = 100;

    public function __construct(
        private readonly InquiryRepository $repository,
        private readonly PaginatorInterface $paginator,
        private readonly AuthorizationMatrix $authorizationMatrix,
        private readonly InquiryLinkImporter $inquiryImporter,
    ) {
    }

    #[Route('/balie/verzoeken', self::ROUTE_NAME_INQUIRIES, methods: ['GET'])]
    #[IsGranted('AuthMatrix.inquiry.read')]
    public function index(Request $request): Response
    {
        $pagination = $this->paginator->paginate(
            $this->repository->getQueryWithDocCountAndDossierCount($this->authorizationMatrix->getActiveOrganisation()),
            $request->query->getInt('page', 1),
            self::MAX_ITEMS_PER_PAGE,
        );

        return $this->render('admin/dossier/woo-decision/inquiry/index.html.twig', [
            'pagination' => $pagination,
        ]);
    }

    #[Route('/balie/verzoeken/link', self::ROUTE_NAME_INQUIRIES_LINK, methods: ['GET'])]
    #[IsGranted('AuthMatrix.inquiry.create')]
    public function link(): Response
    {
        return $this->redirectToRoute(self::ROUTE_NAME_INQUIRIES_LINK_DOCUMENTS);
    }

    #[Route('/balie/verzoeken/link/documenten', self::ROUTE_NAME_INQUIRIES_LINK_DOCUMENTS, methods: ['GET', 'POST'])]
    #[IsGranted('AuthMatrix.inquiry.create')]
    public function linkDocuments(Request $request): Response
    {
        $form = $this->createForm(InquiryLinkDocumentsFormType::class);

        $form->handleRequest($request);

        $cancelButton = $form->get('cancel');
        Assert::isInstanceOf($cancelButton, SubmitButton::class);

        if ($cancelButton->isClicked()) {
            return $this->redirectToRoute('app_admin_inquiries');
        }

        $result = null;
        if ($form->isSubmitted() && $form->isValid()) {
            $uploadedFile = $form->get('upload')->getData();
            if ($uploadedFile instanceof UploadedFile) {
                $result = $this->inquiryImporter->import(
                    $this->authorizationMatrix->getActiveOrganisation(),
                    $uploadedFile,
                );
            }
        }

        return $this->render('admin/dossier/woo-decision/inquiry/link_documents.html.twig', [
            'placeholder' => '',
            'link_documents' => $form,
            'result' => $result,
        ]);
    }
}
