<?php

declare(strict_types=1);

namespace Admin\Tests\Integration\Controller;

use Admin\Tests\Integration\AdminWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Shared\Service\Security\Role;
use Shared\Tests\Factory\OrganisationFactory;
use Shared\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

use function sprintf;

final class UserControllerTest extends AdminWebTestCase
{
    #[DataProvider('indexResponsCodeData')]
    public function testIndexResponseCode(string $role, int $expectedResponseCode): void
    {
        $client = static::createClient();

        $user = UserFactory::new()
            ->isEnabled()
            ->create(['roles' => [$role]]);

        $client
            ->loginUser($user, 'balie')
            ->request('GET', '/balie/gebruikers');

        $this->assertResponseStatusCodeSame($expectedResponseCode);
    }

    /**
     * @return array<string,array{role:value-of<Role>, expectedResponseCode:int}>
     */
    public static function indexResponsCodeData(): array
    {
        return [
            Role::TENANT_ADMIN->value => ['role' => Role::TENANT_ADMIN->value, 'expectedResponseCode' => 200],
            Role::ORGANISATION_ADMIN->value => ['role' => Role::ORGANISATION_ADMIN->value, 'expectedResponseCode' => 200],
            Role::DOSSIER_ADMIN->value => ['role' => Role::DOSSIER_ADMIN->value, 'expectedResponseCode' => 403],
            Role::VIEW_ACCESS->value => ['role' => Role::VIEW_ACCESS->value, 'expectedResponseCode' => 403],
        ];
    }

    /**
     * @param array<array-key, value-of<Role>> $userToEditRoles
     */
    #[DataProvider('modifyResponsCodeData')]
    public function testModifyResponseCode(string $loggedInUserRole, array $userToEditRoles, int $expectedResponseCode): void
    {
        $client = static::createClient();

        $loggedInUser = UserFactory::new()
            ->isEnabled()
            ->create(['roles' => [$loggedInUserRole]]);

        $userToEdit = UserFactory::new()
            ->isEnabled()
            ->create([
                'roles' => $userToEditRoles,
                'organisation' => $loggedInUser->getOrganisation(),
            ]);

        $client
            ->loginUser($loggedInUser, 'balie')
            ->request('GET', sprintf('/balie/gebruiker/%s', $userToEdit->getId()));

        $this->assertResponseStatusCodeSame($expectedResponseCode);
    }

    /**
     * @return array<string, array{loggedInUserRole: value-of<Role>, userToEditRoles: array<array-key, value-of<Role>>, expectedResponseCode: int}>
     */
    public static function modifyResponsCodeData(): array
    {
        return [
            'tenant_admin_edits_role_tenant_admin' => [
                'loggedInUserRole' => Role::TENANT_ADMIN->value,
                'userToEditRoles' => [Role::TENANT_ADMIN->value],
                'expectedResponseCode' => 200,
            ],
            'tenant_admin_edits_role_tenant_admin_and_organisation_admin' => [
                'loggedInUserRole' => Role::TENANT_ADMIN->value,
                'userToEditRoles' => [Role::ORGANISATION_ADMIN->value, Role::ORGANISATION_ADMIN->value],
                'expectedResponseCode' => 200,
            ],
            'tenant_admin_edits_role_organisation_admin' => [
                'loggedInUserRole' => Role::TENANT_ADMIN->value,
                'userToEditRoles' => [Role::ORGANISATION_ADMIN->value],
                'expectedResponseCode' => 200,
            ],
            'tenant_admin_edits_role_dossier_admin' => [
                'loggedInUserRole' => Role::TENANT_ADMIN->value,
                'userToEditRoles' => [Role::DOSSIER_ADMIN->value],
                'expectedResponseCode' => 200,
            ],
            'tenant_admin_edits_role_view_access' => [
                'loggedInUserRole' => Role::TENANT_ADMIN->value,
                'userToEditRoles' => [Role::VIEW_ACCESS->value],
                'expectedResponseCode' => 200,
            ],
            'organisation_admin_edits_role_tenant_admin' => [
                'loggedInUserRole' => Role::ORGANISATION_ADMIN->value,
                'userToEditRoles' => [Role::TENANT_ADMIN->value],
                'expectedResponseCode' => 302,
            ],
            'organisation_admin_edits_role_tenant_admin_and_organisation_role' => [
                'loggedInUserRole' => Role::ORGANISATION_ADMIN->value,
                'userToEditRoles' => [Role::TENANT_ADMIN->value, Role::ORGANISATION_ADMIN->value],
                'expectedResponseCode' => 200,
            ],
            'organisation_admin_edits_role_tenant_admin_and_organisation_role_and_dossier_admin' => [
                'loggedInUserRole' => Role::ORGANISATION_ADMIN->value,
                'userToEditRoles' => [Role::TENANT_ADMIN->value, Role::ORGANISATION_ADMIN->value, Role::DOSSIER_ADMIN->value],
                'expectedResponseCode' => 200,
            ],
            'organisation_admin_edits_role_organisation_admin' => [
                'loggedInUserRole' => Role::ORGANISATION_ADMIN->value,
                'userToEditRoles' => [Role::ORGANISATION_ADMIN->value],
                'expectedResponseCode' => 200,
            ],
            'organisation_admin_edits_role_dossier_admin' => [
                'loggedInUserRole' => Role::ORGANISATION_ADMIN->value,
                'userToEditRoles' => [Role::DOSSIER_ADMIN->value],
                'expectedResponseCode' => 200,
            ],
            'organisation_admin_edits_role_view_access' => [
                'loggedInUserRole' => Role::ORGANISATION_ADMIN->value,
                'userToEditRoles' => [Role::VIEW_ACCESS->value],
                'expectedResponseCode' => 200,
            ],
            'dossier_admin_edits_role_tenant_admin' => [
                'loggedInUserRole' => Role::DOSSIER_ADMIN->value,
                'userToEditRoles' => [Role::TENANT_ADMIN->value],
                'expectedResponseCode' => 403,
            ],
            'dossier_admin_edits_role_organisation_admin' => [
                'loggedInUserRole' => Role::DOSSIER_ADMIN->value,
                'userToEditRoles' => [Role::ORGANISATION_ADMIN->value],
                'expectedResponseCode' => 403,
            ],
            'dossier_admin_edits_role_dossier_admin' => [
                'loggedInUserRole' => Role::DOSSIER_ADMIN->value,
                'userToEditRoles' => [Role::DOSSIER_ADMIN->value],
                'expectedResponseCode' => 403,
            ],
            'dossier_admin_edits_role_view_access' => [
                'loggedInUserRole' => Role::DOSSIER_ADMIN->value,
                'userToEditRoles' => [Role::VIEW_ACCESS->value],
                'expectedResponseCode' => 403,
            ],
            'view_access_edits_role_tenant_admin' => [
                'loggedInUserRole' => Role::VIEW_ACCESS->value,
                'userToEditRoles' => [Role::TENANT_ADMIN->value],
                'expectedResponseCode' => 403,
            ],
            'view_access_edits_role_organisation_admin' => [
                'loggedInUserRole' => Role::VIEW_ACCESS->value,
                'userToEditRoles' => [Role::ORGANISATION_ADMIN->value],
                'expectedResponseCode' => 403,
            ],
            'view_access_edits_role_dossier_admin' => [
                'loggedInUserRole' => Role::VIEW_ACCESS->value,
                'userToEditRoles' => [Role::DOSSIER_ADMIN->value],
                'expectedResponseCode' => 403,
            ],
            'view_access_edits_role_view_access' => [
                'loggedInUserRole' => Role::VIEW_ACCESS->value,
                'userToEditRoles' => [Role::VIEW_ACCESS->value],
                'expectedResponseCode' => 403,
            ],
        ];
    }

    #[DataProvider('indexSortFieldsData')]
    public function testIndexCanBeSortedOnEveryColumn(string $sortField, string $direction): void
    {
        $client = static::createClient();

        $admin = UserFactory::new()->isEnabled()->create(['roles' => [Role::TENANT_ADMIN->value]]);
        UserFactory::new()->isEnabled()->create(['roles' => [Role::VIEW_ACCESS->value]]);
        UserFactory::new()->create(['roles' => [Role::CONTENT_ADMIN->value], 'enabled' => false]);

        $client
            ->loginUser($admin, 'balie')
            ->request('GET', sprintf('/balie/gebruikers?u_sf=%s&u_sd=%s', $sortField, $direction));

        $this->assertResponseIsSuccessful();
    }

    /**
     * @return array<string,array{sortField:string, direction:string}>
     */
    public static function indexSortFieldsData(): array
    {
        $data = [];
        foreach (['u.name', 'organisation_sort', 'role_sort', 'u.enabled', 'last_login_sort'] as $field) {
            foreach (['asc', 'desc'] as $direction) {
                $data[$field . ' ' . $direction] = ['sortField' => $field, 'direction' => $direction];
            }
        }

        return $data;
    }

    public function testIndexShowsActiveAndDeactivatedUsersInOneListFilteredByStatus(): void
    {
        $client = static::createClient();
        $admin = UserFactory::new()->isEnabled()->create(['roles' => [Role::TENANT_ADMIN->value], 'name' => 'Tenant Beheerder']);
        UserFactory::new()->create(['roles' => [Role::VIEW_ACCESS->value], 'enabled' => true, 'name' => 'Actieve Annie']);
        UserFactory::new()->create(['roles' => [Role::VIEW_ACCESS->value], 'enabled' => false, 'name' => 'Inactieve Ivo']);

        $client->loginUser($admin, 'balie');

        $client->request('GET', '/balie/gebruikers');
        $this->assertSelectorTextContains('body', 'Actieve Annie');
        $this->assertSelectorTextContains('body', 'Inactieve Ivo');

        $client->request('GET', '/balie/gebruikers?status=deactivated');
        $this->assertSelectorTextContains('body', 'Inactieve Ivo');
        $this->assertSelectorTextNotContains('body', 'Actieve Annie');
    }

    public function testIndexForOrganisationAdminOnlyListsUsersWithRolesInOwnOrganisation(): void
    {
        $client = static::createClient();
        $organisation = OrganisationFactory::createOne();
        $admin = UserFactory::new()->isEnabled()->create(['roles' => [Role::ORGANISATION_ADMIN->value], 'organisation' => $organisation]);
        UserFactory::new()->create(['roles' => [Role::VIEW_ACCESS->value], 'organisation' => $organisation, 'name' => 'Eigen Eefje']);
        UserFactory::new()->create(['roles' => [Role::VIEW_ACCESS->value], 'name' => 'Vreemde Vera']);
        UserFactory::new()->create(['roles' => [Role::CONTENT_ADMIN->value], 'organisation' => $organisation, 'name' => 'Sitebrede Siem']);

        $client->loginUser($admin, 'balie');
        $client->request('GET', '/balie/gebruikers?organisation=sitewide');

        $this->assertSelectorTextContains('body', 'Eigen Eefje');
        $this->assertSelectorTextNotContains('body', 'Vreemde Vera');
        $this->assertSelectorTextNotContains('body', 'Sitebrede Siem');
    }

    public function testOrganisationAdminCanViewButNotModifyUserWithSitewideRole(): void
    {
        $client = static::createClient();
        $organisation = OrganisationFactory::createOne();
        $admin = UserFactory::new()->isEnabled()->create(['roles' => [Role::ORGANISATION_ADMIN->value], 'organisation' => $organisation]);
        $mixed = UserFactory::new()->isEnabled()->create([
            'roles' => [Role::CONTENT_ADMIN->value, Role::VIEW_ACCESS->value],
            'organisation' => $organisation,
        ]);

        $client->loginUser($admin, 'balie');
        $url = sprintf('/balie/gebruiker/%s', $mixed->getId());

        $client->request('GET', $url);
        $this->assertResponseStatusCodeSame(200);

        $client->request('POST', $url, ['user_info_form' => ['name' => 'Gehackt', 'roles' => [Role::VIEW_ACCESS->value]]]);
        $this->assertResponseStatusCodeSame(403);
        $this->assertSame($mixed->getName(), UserFactory::find($mixed->getId())->getName());
    }

    public function testCreateAsOrganisationAdminAssignsOwnOrganisation(): void
    {
        $client = static::createClient();
        $organisation = OrganisationFactory::createOne();
        $other = OrganisationFactory::createOne();
        $admin = UserFactory::new()->isEnabled()->create(['roles' => [Role::ORGANISATION_ADMIN->value], 'organisation' => $organisation]);

        $client->loginUser($admin, 'balie');
        $this->submitCreate($client, [
            'name' => 'Nieuw',
            'email' => 'nieuw@example.local',
            'roles' => [Role::VIEW_ACCESS->value],
            'organisation' => (string) $other->getId(),
        ]);

        $created = UserFactory::repository()->findOneBy(['email' => 'nieuw@example.local']);
        $this->assertNotNull($created);
        $this->assertSame($organisation->getId()->toRfc4122(), $created->getOrganisation()->getId()->toRfc4122());
    }

    public function testCreateAsTenantAdminRequiresOrganisationForOrganisationRole(): void
    {
        $client = static::createClient();
        $other = OrganisationFactory::createOne();
        $admin = UserFactory::new()->isEnabled()->create(['roles' => [Role::TENANT_ADMIN->value]]);
        $client->loginUser($admin, 'balie');

        $this->submitCreate($client, ['name' => 'Zonder', 'email' => 'zonder@example.local', 'roles' => [Role::VIEW_ACCESS->value]]);
        $this->assertNull(UserFactory::repository()->findOneBy(['email' => 'zonder@example.local']));

        $this->submitCreate($client, [
            'name' => 'Met', 'email' => 'met@example.local', 'roles' => [Role::VIEW_ACCESS->value], 'organisation' => (string) $other->getId(),
        ]);
        $created = UserFactory::repository()->findOneBy(['email' => 'met@example.local']);
        $this->assertNotNull($created);
        $this->assertSame($other->getId()->toRfc4122(), $created->getOrganisation()->getId()->toRfc4122());
    }

    /**
     * @param array<string, mixed> $values
     */
    private function submitCreate(KernelBrowser $client, array $values): void
    {
        $client->disableReboot();
        $crawler = $client->request('GET', '/balie/gebruiker/new');
        $values['_token'] = $crawler->filter('input[name="user_create_form[_token]"]')->attr('value');
        $client->request('POST', '/balie/gebruiker/new', ['user_create_form' => $values]);
    }
}
