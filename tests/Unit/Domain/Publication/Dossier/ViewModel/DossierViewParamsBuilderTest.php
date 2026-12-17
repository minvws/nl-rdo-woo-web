<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Domain\Publication\Dossier\ViewModel;

use Huluti\BreadcrumbsBundle\Model\Breadcrumbs;
use Mockery;
use Mockery\MockInterface;
use Shared\Domain\Department\DepartmentRepository;
use Shared\Domain\Publication\Attachment\Enum\AttachmentLanguageFactory;
use Shared\Domain\Publication\Attachment\Enum\AttachmentTypeFactory;
use Shared\Domain\Publication\Dossier\NoticeNotPublic\NoticeNotPublic;
use Shared\Domain\Publication\Dossier\NoticeNotPublic\NoticeNotPublicRepository;
use Shared\Domain\Publication\Dossier\Type\Covenant\Covenant;
use Shared\Domain\Publication\Dossier\Type\Covenant\CovenantAttachment;
use Shared\Domain\Publication\Dossier\Type\Covenant\CovenantMainDocument;
use Shared\Domain\Publication\Dossier\ViewModel\DossierViewParamsBuilder;
use Shared\Domain\Publication\Dossier\ViewModel\GroundViewFactory;
use Shared\Domain\Publication\Dossier\Workflow\DossierStatusTransition;
use Shared\Domain\Publication\Dossier\Workflow\DossierWorkflowManager;
use Shared\Service\DossierWizard\DossierWizardStatus;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Uid\Uuid;

final class DossierViewParamsBuilderTest extends UnitTestCase
{
    private DossierViewParamsBuilder $builder;
    private Covenant&MockInterface $dossier;
    private DossierWorkflowManager&MockInterface $workflowManager;
    private AttachmentTypeFactory&MockInterface $attachmentTypeFactory;
    private AttachmentLanguageFactory&MockInterface $attachmentLanguageFactory;
    private GroundViewFactory&MockInterface $groundViewFactory;
    private DepartmentRepository&MockInterface $departmentRepository;
    private NoticeNotPublicRepository&MockInterface $noticeNotPublicRepository;

    protected function setUp(): void
    {
        $this->dossier = Mockery::mock(Covenant::class);
        $this->workflowManager = Mockery::mock(DossierWorkflowManager::class);
        $this->attachmentTypeFactory = Mockery::mock(AttachmentTypeFactory::class);
        $this->attachmentLanguageFactory = Mockery::mock(AttachmentLanguageFactory::class);
        $this->groundViewFactory = Mockery::mock(GroundViewFactory::class);
        $this->departmentRepository = Mockery::mock(DepartmentRepository::class);
        $this->noticeNotPublicRepository = Mockery::mock(NoticeNotPublicRepository::class);

        $this->builder = new DossierViewParamsBuilder(
            $this->workflowManager,
            $this->attachmentTypeFactory,
            $this->attachmentLanguageFactory,
            $this->groundViewFactory,
            $this->departmentRepository,
            $this->noticeNotPublicRepository,
        );

        parent::setUp();
    }

    public function testForDossierResetsState(): void
    {
        $this->builder->forDossier($this->dossier)
            ->with('foo', 'bar');

        self::assertEquals(
            ['dossier' => $this->dossier, 'foo' => 'bar'],
            $this->builder->getParams(),
        );

        $this->builder->forDossier($this->dossier);

        self::assertEquals(
            ['dossier' => $this->dossier],
            $this->builder->getParams(),
        );
    }

    public function testWithMainDocumentParams(): void
    {
        $this->dossier->expects('getMainDocumentEntityClass')->times(2)->andReturn(CovenantMainDocument::class);

        $this->workflowManager
            ->expects('isTransitionAllowed')
            ->with($this->dossier, DossierStatusTransition::DELETE_MAIN_DOCUMENT)
            ->andReturnTrue();

        $this->attachmentTypeFactory
            ->expects('makeAsArray')
            ->with(CovenantMainDocument::getAllowedTypes())
            ->andReturn(['types' => 'foo']);

        $this->attachmentLanguageFactory
            ->expects('makeAsArray')
            ->andReturn(['languages' => 'foo']);

        $this->groundViewFactory
            ->expects('makeOptions')
            ->andReturn(['grounds' => 'foo']);

        $this->builder->forDossier($this->dossier)->withMainDocumentParams($this->dossier);

        self::assertEquals(
            [
                'dossier' => $this->dossier,
                'canDeleteDocument' => true,
                'documentTypes' => ['types' => 'foo'],
                'documentLanguages' => ['languages' => 'foo'],
                'documentFileLimits' => CovenantMainDocument::getUploadGroupId()->getFileLimits(),
                'grounds' => ['grounds' => 'foo'],
            ],
            $this->builder->getParams(),
        );
    }

    public function testWithAttachmentParams(): void
    {
        $this->dossier->expects('getAttachmentEntityClass')->times(2)->andReturn(CovenantAttachment::class);

        $this->workflowManager
            ->expects('isTransitionAllowed')
            ->with($this->dossier, DossierStatusTransition::DELETE_ATTACHMENT)
            ->andReturnTrue();

        $this->attachmentTypeFactory
            ->expects('makeAsArray')
            ->with(CovenantAttachment::getAllowedTypes())
            ->andReturn(['types' => 'foo']);

        $this->attachmentLanguageFactory
            ->expects('makeAsArray')
            ->andReturn(['languages' => 'foo']);

        $this->groundViewFactory
            ->expects('makeOptions')
            ->andReturn(['grounds' => 'foo']);

        $this->builder->forDossier($this->dossier)->withAttachmentsParams($this->dossier);

        self::assertEquals(
            [
                'dossier' => $this->dossier,
                'canDeleteAttachments' => true,
                'attachmentTypes' => ['types' => 'foo'],
                'attachmentLanguages' => ['languages' => 'foo'],
                'attachmentFileLimits' => CovenantMainDocument::getUploadGroupId()->getFileLimits(),
                'grounds' => ['grounds' => 'foo'],
            ],
            $this->builder->getParams(),
        );
    }

    public function testWithNoticeNotPublicParams(): void
    {
        $dossierId = Uuid::fromString($this->getFaker()->uuid());
        $this->dossier->expects('getId')
            ->andReturn($dossierId);

        $noticeNotPublic = Mockery::mock(NoticeNotPublic::class);
        $this->noticeNotPublicRepository
            ->expects('findOneByDossierId')
            ->with($dossierId)
            ->andReturn($noticeNotPublic);

        $this->workflowManager
            ->expects('isTransitionAllowed')
            ->with($this->dossier, DossierStatusTransition::DELETE_NOTICE_NOT_PUBLIC)
            ->andReturnTrue();

        $this->builder->forDossier($this->dossier)
            ->withNoticeNotPublicParams($this->dossier);

        self::assertEquals(
            [
                'dossier' => $this->dossier,
                'noticeNotPublic' => $noticeNotPublic,
                'hasNoticeNotPublic' => true,
                'canDeleteNoticeNotPublic' => true,
            ],
            $this->builder->getParams(),
        );
    }

    public function testWithForm(): void
    {
        $form = Mockery::mock(FormInterface::class);

        $this->builder->forDossier($this->dossier)->withForm($form);

        self::assertEquals(
            [
                'dossier' => $this->dossier,
                'form' => $form,
            ],
            $this->builder->getParams(),
        );
    }

    public function testWithWizardStatus(): void
    {
        $status = Mockery::mock(DossierWizardStatus::class);

        $this->builder->forDossier($this->dossier)->withWizardStatus($status);

        self::assertEquals(
            [
                'dossier' => $this->dossier,
                'workflowStatus' => $status,
            ],
            $this->builder->getParams(),
        );
    }

    public function testWith(): void
    {
        $this->builder->forDossier($this->dossier)->with('foo', 'bar');

        self::assertEquals(
            [
                'dossier' => $this->dossier,
                'foo' => 'bar',
            ],
            $this->builder->getParams(),
        );
    }

    public function testWithBreadcrumbs(): void
    {
        $breadcrumbs = Mockery::mock(Breadcrumbs::class);

        $this->builder->forDossier($this->dossier)->withBreadcrumbs($breadcrumbs);

        self::assertEquals(
            [
                'dossier' => $this->dossier,
                'breadcrumbs' => $breadcrumbs,
            ],
            $this->builder->getParams(),
        );
    }

    public function testWithDepartments(): void
    {
        $this->departmentRepository->expects('getNames')->andReturn(['foo', 'bar']);

        $this->builder->forDossier($this->dossier)->withDepartments();

        self::assertEquals(
            [
                'dossier' => $this->dossier,
                'departments' => ['foo', 'bar'],
            ],
            $this->builder->getParams(),
        );
    }
}
