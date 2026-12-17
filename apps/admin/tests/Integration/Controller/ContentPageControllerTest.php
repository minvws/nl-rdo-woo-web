<?php

declare(strict_types=1);

namespace Admin\Tests\Integration\Controller;

use Admin\Tests\Integration\AdminWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Shared\Service\Security\Role;
use Shared\Tests\Factory\UserFactory;

final class ContentPageControllerTest extends AdminWebTestCase
{
    #[DataProvider('contentPagesResponseCodeData')]
    public function testContentPagesResponseCode(string $role, int $expectedResponseCode): void
    {
        $client = static::createClient();

        $user = UserFactory::new()
            ->isEnabled()
            ->create(['roles' => [$role]]);

        $client
            ->loginUser($user, 'balie')
            ->request('GET', '/balie/content-pages');

        $this->assertResponseStatusCodeSame($expectedResponseCode);
    }

    /**
     * @return array<string,array{role:string, expectedResponseCode:int}>
     */
    public static function contentPagesResponseCodeData(): array
    {
        return [
            Role::TENANT_ADMIN->value => ['role' => Role::TENANT_ADMIN->value, 'expectedResponseCode' => 403],
            Role::CONTENT_ADMIN->value => ['role' => Role::CONTENT_ADMIN->value, 'expectedResponseCode' => 200],
            Role::ORGANISATION_ADMIN->value => ['role' => Role::ORGANISATION_ADMIN->value, 'expectedResponseCode' => 403],
            Role::DOSSIER_ADMIN->value => ['role' => Role::DOSSIER_ADMIN->value, 'expectedResponseCode' => 403],
            Role::VIEW_ACCESS->value => ['role' => Role::VIEW_ACCESS->value, 'expectedResponseCode' => 403],
        ];
    }

    #[DataProvider('platformAdminOnlyPathData')]
    public function testContentAdminCannotAccessPlatformAdminFunctionality(string $path): void
    {
        $client = static::createClient();

        $user = UserFactory::new()
            ->isEnabled()
            ->asContentAdmin()
            ->create();

        $client
            ->loginUser($user, 'balie')
            ->request('GET', $path);

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @return array<string,array{path:string}>
     */
    public static function platformAdminOnlyPathData(): array
    {
        return [
            'elastic' => ['path' => '/balie/elastic'],
            'data-checks' => ['path' => '/balie/data-checks'],
        ];
    }
}
