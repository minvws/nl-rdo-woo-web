<?php

declare(strict_types=1);

namespace Shared\Controller\Admin;

use Shared\Domain\Department\Department;
use Shared\Domain\Department\DepartmentRepository;
use Shared\Domain\Department\DepartmentService;
use Shared\Domain\Department\LandingPage\ViewModel\DepartmentLandingPageViewFactory;
use Shared\Form\DepartmentLandingPage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

class DepartmentLandingPageController extends AbstractController
{
    public const string ROUTE_NAME_DEPARTMENT_LANDING_PAGES = 'app_admin_department_landing_pages';
    public const string ROUTE_NAME_DEPARTMENT_LANDING_PAGE_EDIT = 'app_admin_department_landing_page_edit';

    public function __construct(
        private readonly DepartmentRepository $repository,
        private readonly TranslatorInterface $translator,
        private readonly DepartmentService $departmentService,
        private readonly DepartmentLandingPageViewFactory $viewFactory,
    ) {
    }

    #[Route('/balie/landingpages', self::ROUTE_NAME_DEPARTMENT_LANDING_PAGES, methods: ['GET'])]
    #[IsGranted('AuthMatrix.department_landing_page.read')]
    public function index(): Response
    {
        return $this->render('admin/departments/landing_pages.html.twig', [
            'departments' => $this->repository->getAllPublicDepartments(),
        ]);
    }

    #[Route('/balie/bestuursorganen/{id}/landingpage', self::ROUTE_NAME_DEPARTMENT_LANDING_PAGE_EDIT, methods: ['GET', 'POST'])]
    #[IsGranted('AuthMatrix.department_landing_page.update')]
    public function edit(Request $request, Department $department): Response
    {
        if (! $this->departmentService->userCanEditLandingpage($department)) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(DepartmentLandingPage::class, $department);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->repository->save($department, true);
            $this->addFlash('backend', ['success' => $this->translator->trans('admin.department.landing_page.modified')]);

            return $this->redirectToRoute(
                $this->isGranted('AuthMatrix.department.read')
                    ? DepartmentController::ROUTE_NAME_DEPARTMENTS
                    : self::ROUTE_NAME_DEPARTMENT_LANDING_PAGES,
            );
        }

        return $this->render('admin/departments/landing_page_edit.html.twig', [
            'department' => $this->viewFactory->make($department),
            'form' => $form,
        ]);
    }
}
