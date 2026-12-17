<?php

declare(strict_types=1);

namespace PublicationApi\Api\Dossier;

use ApiPlatform\Validator\Exception\ValidationException;
use Shared\Domain\Publication\Dossier\AbstractDossier;
use Shared\Domain\Publication\Dossier\Workflow\DossierStatusTransition;
use Shared\Domain\Publication\Dossier\Workflow\DossierWorkflowManager;
use Shared\Validator\Violation\ConstraintViolationBuilder;

readonly class NoticeNotPublicValidator
{
    public function __construct(
        private DossierWorkflowManager $dossierWorkflowManager,
    ) {
    }

    public function validateDelete(AbstractDossier $dossier): void
    {
        if ($this->dossierWorkflowManager->isTransitionAllowed($dossier, DossierStatusTransition::DELETE_NOTICE_NOT_PUBLIC)) {
            return;
        }

        throw new ValidationException(ConstraintViolationBuilder::createList(
            ConstraintViolationBuilder::forModifiedSubEntity('noticeNotPublic'),
        ));
    }
}
