<?php

declare(strict_types=1);

namespace Admin\Controller;

use Admin\Domain\Authentication\UserService;
use Admin\Form\User\DisableUserFormType;
use Admin\Form\User\EnableUserFormType;
use Admin\Form\User\ResetPasswordFormType;
use Admin\Form\User\ResetTwoFactorAuthFormType;
use Admin\Form\User\UserCreateFormType;
use Admin\Form\User\UserFilterFormType;
use Admin\Form\User\UserInfoFormType;
use Shared\Domain\Organisation\Organisation;
use Shared\Domain\Organisation\OrganisationRepository;
use Shared\Service\PaginatorFactory;
use Shared\Service\Security\Authorization\AuthorizationMatrix;
use Shared\Service\Security\Authorization\AuthorizationMatrixFilter;
use Shared\Service\Security\Role;
use Shared\Service\Security\User;
use Shared\Service\Security\UserFilter;
use Shared\Service\Security\UserRepository;
use Shared\Service\Security\ViewModel\UserViewFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\Translation\TranslatorInterface;
use Webmozart\Assert\Assert;

use function is_string;

class UserController extends AbstractController
{
    public const string ROUTE_NAME_USERS = 'app_admin_users';
    public const string ROUTE_NAME_USER_CREATE = 'app_admin_user_create';
    public const string ROUTE_NAME_USER_PDF = 'app_admin_user_pdf';
    public const string ROUTE_NAME_USER = 'app_admin_user';

    private const string RESET_USER_KEY = 'reset_user';

    public function __construct(
        private readonly UserRepository $repository,
        private readonly UserService $userService,
        private readonly TranslatorInterface $translator,
        private readonly AuthorizationMatrix $authorizationMatrix,
        private readonly PaginatorFactory $paginatorFactory,
        private readonly Security $security,
        private readonly OrganisationRepository $organisationRepository,
        private readonly UserViewFactory $userViewFactory,
    ) {
    }

    #[Route('/balie/gebruikers', self::ROUTE_NAME_USERS, methods: ['GET'])]
    #[IsGranted('AuthMatrix.user.read')]
    public function index(Request $request): Response
    {
        // Remove any reset data from the session as soon as we return back to the user list. This is not
        // 100% foolproof but it should work in most cases. In cases it doesn't, there is nothing wrong as
        // the data is never shown to the user.
        if ($request->getSession()->has(self::RESET_USER_KEY)) {
            $request->getSession()->remove(self::RESET_USER_KEY);
        }

        $isOrganisationOnly = $this->authorizationMatrix->hasFilter('user', 'read', AuthorizationMatrixFilter::ORGANISATION_ONLY);
        $filterForm = $this->createForm(UserFilterFormType::class, null, [
            'locked_organisation' => $isOrganisationOnly ? $this->authorizationMatrix->getActiveOrganisation() : null,
        ]);
        $filterForm->handleRequest($request);

        $filter = $this->createFilter($filterForm);

        $users = $this->paginatorFactory->createForQuery(
            key: 'u',
            query: $this->repository->findByFilterQuery($filter),
            defaultSortField: 'u.name',
        );
        Assert::allIsInstanceOf($users, User::class);
        $users->setItems($this->userViewFactory->makeCollection($users));

        return $this->render('admin/user/index.html.twig', [
            'users' => $users,
            'filterForm' => $filterForm,
        ]);
    }

    private function createFilter(FormInterface $form): UserFilter
    {
        $organisationId = $form->get('organisation')->getData();
        $organisation = is_string($organisationId) && $organisationId !== UserFilterFormType::SITEWIDE_ONLY
            ? $this->organisationRepository->find(Uuid::fromString($organisationId))
            : null;

        $search = $form->get('q')->getData();
        $role = $form->get('role')->getData();

        return new UserFilter(
            search: is_string($search) && $search !== '' ? $search : null,
            organisation: $organisation,
            onlySitewideRoles: $organisationId === UserFilterFormType::SITEWIDE_ONLY,
            role: is_string($role) ? $role : null,
            isEnabled: match ($form->get('status')->getData()) {
                UserFilterFormType::STATUS_ACTIVE => true,
                UserFilterFormType::STATUS_DEACTIVATED => false,
                default => null,
            },
        );
    }

    #[Route('/balie/gebruiker/new', self::ROUTE_NAME_USER_CREATE, methods: ['GET', 'POST'])]
    #[IsGranted('AuthMatrix.user.create')]
    public function create(Request $request): Response
    {
        $userForm = $this->createForm(UserCreateFormType::class);

        $userForm->handleRequest($request);
        if ($userForm->isSubmitted() && $userForm->isValid()) {
            $name = $userForm->get('name')->getData();
            Assert::string($name);

            $email = $userForm->get('email')->getData();
            Assert::string($email);

            $selectedOrganisation = $userForm->get('organisation')->getData();
            $organisation = $selectedOrganisation instanceof Organisation
                ? $selectedOrganisation
                : $this->authorizationMatrix->getActiveOrganisation();
            ['plainPassword' => $plainPassword, 'user' => $user] = $this->userService->createUser(
                name: $name,
                email: $email,
                roles: $this->getSelectedRoles($userForm),
                organisation: $organisation,
            );

            // We need to save the user id and password in the session so we can show it on the next page.
            // This is not ideal, but the session is encrypted and the password needs to be changed on first
            // time use.
            $request->getSession()->set(
                self::RESET_USER_KEY,
                [
                    'user_id' => $user->getId(),
                    'plainTextPassword' => $plainPassword,
                ],
            );

            return $this->render('admin/user/created.html.twig', [
                'mode' => 'created',
                'user' => $user,
            ]);
        }

        return $this->render('admin/user/create.html.twig', [
            'userForm' => $userForm,
        ]);
    }

    #[Route('/balie/gebruiker/pdf', self::ROUTE_NAME_USER_PDF, methods: ['GET'])]
    #[IsGranted('AuthMatrix.user.update')]
    public function viewUserCredentials(Request $request): Response
    {
        if (! $request->getSession()->has(self::RESET_USER_KEY)) {
            throw $this->createNotFoundException();
        }

        // Remove the data from the session as soon as possible
        $data = $request->getSession()->get(self::RESET_USER_KEY);
        $request->getSession()->remove('reset_user');

        /** @var array{user_id: int, plainTextPassword: string} $data */
        $user = $this->repository->find($data['user_id']);
        if (! $user instanceof User) {
            throw $this->createNotFoundException();
        }

        return $this->render('admin/user/credentials.html.twig', [
            'user' => $user,
            'password' => $data['plainTextPassword'],
            'qrcode' => $this->userService->get2faQrCodeImage($user),
        ]);
    }

    #[Route('/balie/gebruiker/{id}', self::ROUTE_NAME_USER, methods: ['GET', 'POST'])]
    #[IsGranted('AuthMatrix.user.update')]
    public function modify(Request $request, User $user): Response
    {
        $loggedInUser = $this->getUser();

        if ($user === $loggedInUser) {
            $this->addFlash('backend', ['danger' => $this->translator->trans('admin.user.error.edit_own_account_not_allowed')]);

            return $this->redirectToRoute('app_admin_users');
        }

        if (
            $this->authorizationMatrix->hasFilter('user', 'update', AuthorizationMatrixFilter::ORGANISATION_ONLY)
            && (! $user->hasOrganisationRole() || $user->getOrganisation() !== $this->authorizationMatrix->getActiveOrganisation())
        ) {
            $this->addFlash('backend', ['danger' => $this->translator->trans('admin.user.error.edit_other_organisation_account_not_allowed')]);

            return $this->redirectToRoute('app_admin_users');
        }

        $isReadOnly = $user->hasSitewideRole() && ! $this->security->isGranted('AuthMatrix.tenant_admin.update');
        if ($isReadOnly && $request->isMethod('POST')) {
            throw $this->createAccessDeniedException();
        }

        $userInfoForm = $this->createForm(UserInfoFormType::class, $user, ['disabled' => $isReadOnly]);
        $userResetPasswordForm = $this->createForm(ResetPasswordFormType::class);
        $userResetTwoFactorAuthForm = $this->createForm(ResetTwoFactorAuthFormType::class);
        $userDisableForm = $this->createForm(DisableUserFormType::class);
        $userEnableForm = $this->createForm(EnableUserFormType::class);

        // Handle all forms that may be submitted
        $response = $isReadOnly ? null : $this->handleInfoForm($userInfoForm, $request, $user) ??
            $this->handleResetPasswordForm($userResetPasswordForm, $request, $user) ??
            $this->handleResetTwoFactorAuthForm($userResetTwoFactorAuthForm, $request, $user) ??
            $this->handleDisableForm($userDisableForm, $request, $user) ??
            $this->handleEnableForm($userEnableForm, $request, $user);
        if ($response instanceof Response) {
            return $response;
        }

        return $this->render('admin/user/edit.html.twig', [
            'user' => $user,
            'user_view' => $this->userViewFactory->make($user),
            'is_read_only' => $isReadOnly,
            'user_info' => $userInfoForm,
            'user_reset_password' => $userResetPasswordForm,
            'user_reset_two_factor_auth' => $userResetTwoFactorAuthForm,
            'user_disable' => $userDisableForm,
            'user_enable' => $userEnableForm,
        ]);
    }

    protected function handleInfoForm(FormInterface $form, Request $request, User $user): ?Response
    {
        $unchangedUser = clone $user;

        $form->handleRequest($request);
        if (! $form->isSubmitted() || ! $form->isValid()) {
            return null;
        }

        /** @var User $loggedInUser */
        $loggedInUser = $this->getUser();

        $organisation = $form->get('organisation')->getData();

        $this->userService->updateRoles(
            $loggedInUser,
            $unchangedUser,
            $user,
            $this->getSelectedRoles($form),
            $organisation instanceof Organisation ? $organisation : null,
        );

        $this->addFlash('backend', ['success' => $this->translator->trans('admin.user.user_modified')]);

        return $this->redirectToRoute('app_admin_users');
    }

    protected function handleDisableForm(FormInterface $form, Request $request, User $user): ?Response
    {
        $form->handleRequest($request);
        if (! $form->isSubmitted() || ! $form->isValid()) {
            return null;
        }

        /** @var User $actor */
        $actor = $this->getUser();
        $this->userService->disable($user, $actor);

        $userName = $user->getName();
        $this->addFlash('backend', ['success' => $this->translator
            ->trans('admin.user.user_deactivated', ['{name}' => $userName])]);

        return $this->redirectToRoute('app_admin_users');
    }

    protected function handleEnableForm(FormInterface $form, Request $request, User $user): ?Response
    {
        $form->handleRequest($request);
        if (! $form->isSubmitted() || ! $form->isValid()) {
            return null;
        }

        /** @var User $actor */
        $actor = $this->getUser();
        $this->userService->enable($user, $actor);

        $userName = $user->getName();
        $this->addFlash(
            'backend',
            ['success' => $this->translator->trans('admin.user.user_activated', ['{name}' => $userName])],
        );

        return $this->redirectToRoute('app_admin_users');
    }

    protected function handleResetPasswordForm(FormInterface $form, Request $request, User $user): ?Response
    {
        $form->handleRequest($request);
        if (! $form->isSubmitted() || ! $form->isValid()) {
            return null;
        }

        $password = $this->userService->resetPassword($user);

        // We need to save the user id and password in the session so we can show it on the next page.
        // This is not ideal, but the session is encrypted and the password needs to be changed on first
        // time use.
        $request->getSession()->set(
            self::RESET_USER_KEY,
            [
                'user_id' => $user->getId(),
                'plainTextPassword' => $password,
            ],
        );

        return $this->render('admin/user/created.html.twig', [
            'mode' => 'modified',
            'user' => $user,
        ]);
    }

    protected function handleResetTwoFactorAuthForm(FormInterface $form, Request $request, User $user): ?Response
    {
        $form->handleRequest($request);
        if (! $form->isSubmitted() || ! $form->isValid()) {
            return null;
        }

        $this->userService->resetTwoFactorAuth($user);

        // We need to save the user id and password in the session so we can show it on the next page.
        // This is not ideal, but the session is encrypted and the password needs to be changed on first
        // time use.
        $request->getSession()->set(
            self::RESET_USER_KEY,
            [
                'user_id' => $user->getId(),
                'plainTextPassword' => '',
            ],
        );

        return $this->render('admin/user/created.html.twig', [
            'mode' => 'modified',
            'user' => $user,
        ]);
    }

    /**
     * @return list<value-of<Role>>
     */
    private function getSelectedRoles(FormInterface $form): array
    {
        $roleValues = $form->get('roles')->getData();
        Assert::isArray($roleValues);
        Assert::allString($roleValues);

        $roles = [];
        foreach ($roleValues as $roleValue) {
            $roles[] = Role::from($roleValue)->value;
        }

        return $roles;
    }
}
