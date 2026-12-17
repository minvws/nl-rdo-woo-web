<?php

declare(strict_types=1);

namespace Shared\Domain\Publication\Dossier\Admin\Action;

use Shared\Domain\Publication\Dossier\AbstractDossier;
use Shared\Domain\Publication\Dossier\DossierDispatcher;
use Shared\Service\Security\Authorization\AuthorizationMatrix;

readonly class DeleteDossierAdminAction implements DossierAdminActionInterface
{
    public function __construct(
        private DossierDispatcher $dossierDispatcher,
        private AuthorizationMatrix $authorizationMatrix,
    ) {
    }

    public function getAdminAction(): DossierAdminAction
    {
        return DossierAdminAction::DELETE;
    }

    public function supports(AbstractDossier $dossier): bool
    {
        return $this->authorizationMatrix->isAuthorized('dossier', 'delete');
    }

    public function execute(AbstractDossier $dossier): void
    {
        $this->dossierDispatcher->dispatchDeleteDossierCommand(
            dossierId: $dossier->getId(),
            overrideWorkflow: true,
        );
    }

    public function needsConfirmation(): bool
    {
        return true;
    }
}
