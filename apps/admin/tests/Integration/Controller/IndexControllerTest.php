<?php

declare(strict_types=1);

namespace Admin\Tests\Integration\Controller;

use Admin\Tests\Integration\AdminWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Shared\Service\Security\Role;
use Shared\Tests\Factory\UserFactory;
use Symfony\Component\HttpFoundation\Response;

final class IndexControllerTest extends AdminWebTestCase
{
    #[DataProvider('indexData')]
    public function testIndex(Role $role): void
    {
        $client = static::createClient();

        $user = UserFactory::new()
            ->isEnabled()
            ->create(['roles' => [$role->value]]);

        $client
            ->loginUser($user, 'balie')
            ->request('GET', '/balie');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-e2e-name="dashboard-documentation-link"]');
    }

    /**
     * @return array<string,array{role:Role}>
     */
    public static function indexData(): array
    {
        $data = [];
        foreach (Role::cases() as $role) {
            $data[$role->value] = ['role' => $role];
        }

        return $data;
    }

    public function testIndexWhenUserNotEnabled(): void
    {
        $client = static::createClient();

        $user = UserFactory::new()
            ->create([
                'enabled' => false,
                'changepwd' => false,
                'roles' => [Role::TENANT_ADMIN->value],
            ]);

        $client
            ->loginUser($user, 'balie')
            ->request('GET', '/balie/dossiers');

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testIndexRedirectWithInvalidHostHeader(): void
    {
        $client = static::createClient();

        $user = UserFactory::new()
            ->isEnabled()
            ->create(['roles' => [Role::TENANT_ADMIN->value]]);

        $client
            ->loginUser($user, 'balie')
            ->request('GET', '/balie', [], [], [
                'HTTP_HOST' => 'example.com',
            ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }
}
