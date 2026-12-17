<?php

declare(strict_types=1);

namespace PublicationApi\Tests\Unit\Api\Dossier;

use ApiPlatform\Validator\Exception\ValidationException;
use Mockery;
use PublicationApi\Api\Dossier\NoticeNotPublicValidator;
use Shared\Domain\Publication\Dossier\AbstractDossier;
use Shared\Domain\Publication\Dossier\Workflow\DossierStatusTransition;
use Shared\Domain\Publication\Dossier\Workflow\DossierWorkflowManager;
use Shared\Tests\Unit\UnitTestCase;

class NoticeNotPublicValidatorTest extends UnitTestCase
{
    public function testValidateDeleteSucceedsWhenTransitionIsAllowed(): void
    {
        $dossierWorkflowManager = Mockery::mock(DossierWorkflowManager::class);
        $dossier = Mockery::mock(AbstractDossier::class);

        $dossierWorkflowManager->expects('isTransitionAllowed')
            ->with($dossier, DossierStatusTransition::DELETE_NOTICE_NOT_PUBLIC)
            ->andReturnTrue();

        $noticeNotPublicValidator = new NoticeNotPublicValidator($dossierWorkflowManager);

        $noticeNotPublicValidator->validateDelete($dossier);
    }

    public function testValidateDeleteThrowsWhenTransitionIsNotAllowed(): void
    {
        $dossierWorkflowManager = Mockery::mock(DossierWorkflowManager::class);
        $dossier = Mockery::mock(AbstractDossier::class);

        $dossierWorkflowManager->expects('isTransitionAllowed')
            ->with($dossier, DossierStatusTransition::DELETE_NOTICE_NOT_PUBLIC)
            ->andReturnFalse();

        $noticeNotPublicValidator = new NoticeNotPublicValidator($dossierWorkflowManager);

        $this->expectException(ValidationException::class);

        $noticeNotPublicValidator->validateDelete($dossier);
    }
}
