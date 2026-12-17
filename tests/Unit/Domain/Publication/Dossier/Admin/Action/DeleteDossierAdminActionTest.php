<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Domain\Publication\Dossier\Admin\Action;

use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Shared\Domain\Publication\Dossier\Admin\Action\DeleteDossierAdminAction;
use Shared\Domain\Publication\Dossier\Admin\Action\DossierAdminAction;
use Shared\Domain\Publication\Dossier\DossierDispatcher;
use Shared\Domain\Publication\Dossier\Type\WooDecision\WooDecision;
use Shared\Service\Security\Authorization\AuthorizationMatrix;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Uid\Uuid;

final class DeleteDossierAdminActionTest extends UnitTestCase
{
    public function testGetAdminAction(): void
    {
        $action = new DeleteDossierAdminAction(
            Mockery::mock(DossierDispatcher::class),
            Mockery::mock(AuthorizationMatrix::class),
        );

        self::assertEquals(DossierAdminAction::DELETE, $action->getAdminAction());
    }

    #[DataProvider('supportsProvider')]
    public function testSupports(bool $isAuthorized): void
    {
        $authorizationMatrix = Mockery::mock(AuthorizationMatrix::class);
        $authorizationMatrix->expects('isAuthorized')
            ->with('dossier', 'delete')
            ->andReturn($isAuthorized);

        $action = new DeleteDossierAdminAction(
            Mockery::mock(DossierDispatcher::class),
            $authorizationMatrix,
        );

        self::assertSame($isAuthorized, $action->supports(Mockery::mock(WooDecision::class)));
    }

    /**
     * @return array<string, array{isAuthorized: bool}>
     */
    public static function supportsProvider(): array
    {
        return [
            'authorized' => ['isAuthorized' => true],
            'not authorized' => ['isAuthorized' => false],
        ];
    }

    public function testNeedsConfirmation(): void
    {
        $action = new DeleteDossierAdminAction(
            Mockery::mock(DossierDispatcher::class),
            Mockery::mock(AuthorizationMatrix::class),
        );

        self::assertTrue($action->needsConfirmation());
    }

    public function testExecute(): void
    {
        $dossierId = Uuid::v6();

        $dossier = Mockery::mock(WooDecision::class);
        $dossier->expects('getId')->andReturn($dossierId);

        $dossierDispatcher = Mockery::mock(DossierDispatcher::class);
        $dossierDispatcher->expects('dispatchDeleteDossierCommand')->with($dossierId, true);

        $action = new DeleteDossierAdminAction(
            $dossierDispatcher,
            Mockery::mock(AuthorizationMatrix::class),
        );

        $action->execute($dossier);
    }
}
