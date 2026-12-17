<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Domain\Publication\History;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Mockery;
use Mockery\MockInterface;
use Shared\Domain\Publication\Dossier\Type\WooDecision\WooDecision;
use Shared\Domain\Publication\History\DossierEntityUpdateListener;
use Shared\Domain\Publication\History\History;
use Shared\Tests\Unit\UnitTestCase;
use Shared\ValueObject\PlainDate;
use Symfony\Component\Uid\Uuid;

class DossierEntityUpdateListenerTest extends UnitTestCase
{
    private EntityManagerInterface&MockInterface $entityManager;
    private DossierEntityUpdateListener $listener;

    protected function setUp(): void
    {
        $this->entityManager = Mockery::mock(EntityManagerInterface::class);

        $this->listener = new DossierEntityUpdateListener(
            $this->entityManager,
        );

        parent::setUp();
    }

    public function testHistoryLoggingForUpdate(): void
    {
        $preUpdateArgs = Mockery::mock(PreUpdateEventArgs::class);
        $dossier = Mockery::mock(WooDecision::class);
        $dossier->expects('getId')->times(3)->andReturn(Uuid::v6());
        $dossier->expects('getPublicationDate')->andReturn(PlainDate::create('2026-11-26'));
        $dossier->expects('getPreviewDate')->andReturn(PlainDate::today());

        foreach (['decisionDate', 'title', 'summary', 'previewDate'] as $fieldName) {
            $preUpdateArgs->expects('hasChangedField')->with($fieldName)->andReturnTrue();
            $preUpdateArgs->expects('getOldValue')->with($fieldName)->andReturn('foo');
            $preUpdateArgs->expects('getNewValue')->with($fieldName)->andReturn('bar');
        }

        $preUpdateArgs->expects('hasChangedField')->with('publicationDate')->andReturnTrue();
        $preUpdateArgs->expects('getOldValue')->with('publicationDate')->twice()
            ->andReturn(PlainDate::create('2026-08-24'));
        $preUpdateArgs->expects('getNewValue')->with('publicationDate')->andReturn(PlainDate::create('2026-11-26'));

        $this->listener->preUpdate($dossier, $preUpdateArgs);

        $postUpdateArgs = Mockery::mock(PostUpdateEventArgs::class);

        $this->entityManager->expects('persist')->with(Mockery::on(
            static fn (History $history): bool => $history->getContextKey() === 'dossier_updated',
        ));

        $this->entityManager->expects('persist')->with(Mockery::on(
            static fn (History $history): bool => $history->getContextKey() === 'dossier_update_publication_date_from_to',
        ));

        $this->entityManager->expects('persist')->with(Mockery::on(
            static fn (History $history): bool => $history->getContextKey() === 'dossier_update_preview_date',
        ));

        $this->entityManager->expects('flush');

        $this->listener->postUpdate($dossier, $postUpdateArgs);
    }

    public function testHistoryLoggingForPublicationDateContainsOldAndNewDate(): void
    {
        $preUpdateArgs = Mockery::mock(PreUpdateEventArgs::class);
        $dossier = Mockery::mock(WooDecision::class);
        $dossier->expects('getId')->andReturn(Uuid::v6());
        $dossier->expects('getPublicationDate')->andReturn(PlainDate::create('2026-11-26'));

        $preUpdateArgs->expects('hasChangedField')->with('publicationDate')->andReturnTrue();
        $preUpdateArgs->expects('getOldValue')->with('publicationDate')->twice()
            ->andReturn(PlainDate::create('2026-08-24'));
        $preUpdateArgs->expects('getNewValue')->with('publicationDate')->andReturn(PlainDate::create('2026-11-26'));

        foreach (['decisionDate', 'title', 'summary', 'previewDate'] as $fieldName) {
            $preUpdateArgs->expects('hasChangedField')->with($fieldName)->andReturnFalse();
        }

        $this->listener->preUpdate($dossier, $preUpdateArgs);

        $postUpdateArgs = Mockery::mock(PostUpdateEventArgs::class);

        $this->entityManager->expects('persist')->with(Mockery::on(
            static fn (History $history): bool => $history->getContextKey() === 'dossier_update_publication_date_from_to'
                && $history->getContext() === ['oldDate' => '24-08-2026', 'date' => '26-11-2026'],
        ));
        $this->entityManager->expects('flush');

        $this->listener->postUpdate($dossier, $postUpdateArgs);
    }

    public function testHistoryLoggingSkipsInitialValues(): void
    {
        $preUpdateArgs = Mockery::mock(PreUpdateEventArgs::class);
        $dossier = Mockery::mock(WooDecision::class);

        $preUpdateArgs->expects('hasChangedField')->with('decisionDate')->andReturnTrue();
        $preUpdateArgs->expects('getOldValue')->with('decisionDate')->andReturnNull();

        $preUpdateArgs->expects('hasChangedField')->with('title')->andReturnTrue();
        $preUpdateArgs->expects('getOldValue')->with('title')->andReturn('');

        $preUpdateArgs->expects('hasChangedField')->with('summary')->andReturnTrue();
        $preUpdateArgs->expects('getOldValue')->with('summary')->andReturn('');

        $preUpdateArgs->expects('hasChangedField')->with('publicationDate')->andReturnTrue();
        $preUpdateArgs->expects('getOldValue')->with('publicationDate')->andReturnNull();

        $preUpdateArgs->expects('hasChangedField')->with('previewDate')->andReturnTrue();
        $preUpdateArgs->expects('getOldValue')->with('previewDate')->andReturnNull();

        $this->listener->preUpdate($dossier, $preUpdateArgs);

        $postUpdateArgs = Mockery::mock(PostUpdateEventArgs::class);

        $this->entityManager->shouldNotHaveReceived('persist');
        $this->entityManager->shouldNotHaveReceived('flush');

        $this->listener->postUpdate($dossier, $postUpdateArgs);
    }

    public function testHistoryLoggingTreatsAClearedValueObjectAsAnUpdate(): void
    {
        $preUpdateArgs = Mockery::mock(PreUpdateEventArgs::class);
        $dossier = Mockery::mock(WooDecision::class);
        $dossier->expects('getId')->andReturn(Uuid::v6());

        $preUpdateArgs->expects('hasChangedField')->with('decisionDate')->andReturnTrue();
        $preUpdateArgs->expects('getOldValue')->with('decisionDate')->andReturn(PlainDate::create('2025-12-21'));
        $preUpdateArgs->expects('getNewValue')->with('decisionDate')->andReturnNull();

        foreach (['title', 'summary', 'publicationDate', 'previewDate'] as $fieldName) {
            $preUpdateArgs->expects('hasChangedField')->with($fieldName)->andReturnFalse();
        }

        $this->listener->preUpdate($dossier, $preUpdateArgs);

        $postUpdateArgs = Mockery::mock(PostUpdateEventArgs::class);

        $this->entityManager->expects('persist')->with(Mockery::on(
            static fn (History $history): bool => $history->getContextKey() === 'dossier_updated'
                && $history->getContext() === ['changes' => ['%history.value.decision_date%']],
        ));
        $this->entityManager->expects('flush');

        $this->listener->postUpdate($dossier, $postUpdateArgs);
    }

    public function testHistoryLoggingSkipsValueObjectsThatDidNotChange(): void
    {
        $preUpdateArgs = Mockery::mock(PreUpdateEventArgs::class);
        $dossier = Mockery::mock(WooDecision::class);

        foreach (['decisionDate', 'publicationDate', 'previewDate'] as $fieldName) {
            $preUpdateArgs->expects('hasChangedField')->with($fieldName)->andReturnTrue();
            $preUpdateArgs->expects('getOldValue')->with($fieldName)->andReturn(PlainDate::create('2025-12-21'));
            $preUpdateArgs->expects('getNewValue')->with($fieldName)->andReturn(PlainDate::create('2025-12-21'));
        }

        foreach (['title', 'summary'] as $fieldName) {
            $preUpdateArgs->expects('hasChangedField')->with($fieldName)->andReturnFalse();
        }

        $this->listener->preUpdate($dossier, $preUpdateArgs);

        $postUpdateArgs = Mockery::mock(PostUpdateEventArgs::class);

        $this->entityManager->shouldNotHaveReceived('persist');
        $this->entityManager->shouldNotHaveReceived('flush');

        $this->listener->postUpdate($dossier, $postUpdateArgs);
    }

    public function testPostUpdateDoesNotPersistEntriesOfAnEarlierUpdateAgain(): void
    {
        $oldTitle = $this->getFaker()->sentence();
        $newTitle = $this->getFaker()->sentence();

        $dossier = Mockery::mock(WooDecision::class);
        $dossier->expects('getId')->andReturn(Uuid::v6());

        $preUpdateArgs = Mockery::mock(PreUpdateEventArgs::class);
        $preUpdateArgs->expects('hasChangedField')->with('title')->andReturnTrue();
        $preUpdateArgs->expects('getOldValue')->with('title')->andReturn($oldTitle);
        $preUpdateArgs->expects('getNewValue')->with('title')->andReturn($newTitle);
        foreach (['decisionDate', 'summary', 'publicationDate', 'previewDate'] as $fieldName) {
            $preUpdateArgs->expects('hasChangedField')->with($fieldName)->andReturnFalse();
        }

        $entityManager = Mockery::mock(EntityManagerInterface::class);
        $entityManager->expects('persist')->with(Mockery::on(
            static fn (History $history): bool => $history->getContextKey() === 'dossier_updated',
        ));
        $entityManager->expects('flush');

        $listener = new DossierEntityUpdateListener($entityManager);
        $listener->preUpdate($dossier, $preUpdateArgs);

        $postUpdateArgs = Mockery::mock(PostUpdateEventArgs::class);

        $listener->postUpdate($dossier, $postUpdateArgs);
        $listener->postUpdate($dossier, $postUpdateArgs);
    }
}
