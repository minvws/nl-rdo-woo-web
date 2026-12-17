<?php

declare(strict_types=1);

namespace Shared\Tests\Integration\Domain\Publication\Dossier\Type;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Shared\Domain\Publication\Dossier\Type\DossierValidationGroup;
use Shared\Tests\Factory\OrganisationFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\Disposition\DispositionFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionFactory;
use Shared\Tests\Integration\AdminApplication;
use Shared\Tests\Integration\SharedWebTestCase;
use Shared\ValueObject\ExternalId;
use Shared\ValueObject\PlainDate;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class AbstractDossierTest extends SharedWebTestCase
{
    use AdminApplication;

    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = self::fromContainer(ValidatorInterface::class);
    }

    public function testSetAndGetExternalId(): void
    {
        $externalId = ExternalId::create('mocked-external-id');

        $disposition = DispositionFactory::new()->create();
        $disposition->setExternalId($externalId);

        self::assertSame($externalId, $disposition->getExternalId());
    }

    public function testIsCreatedByApiWithExternalId(): void
    {
        $disposition = DispositionFactory::new()->create();
        $disposition->setExternalId($this->getFaker()->externalId());

        self::assertTrue($disposition->isCreatedByApi());
    }

    public function testIsCreatedByApiWithoutExternalId(): void
    {
        $disposition = DispositionFactory::new()->create();

        self::assertFalse($disposition->isCreatedByApi());
    }

    public function testSettingIdenticalExternalIdWithinSameOrganisationFails(): void
    {
        $existingExternalId = $this->getFaker()->externalId();

        $organisation = OrganisationFactory::createOne();
        DispositionFactory::createOne([
            'organisation' => $organisation,
            'externalId' => $existingExternalId,
        ]);
        $dispositionTwo = DispositionFactory::new()->withoutPersisting()->create([
            'organisation' => $organisation,
            'externalId' => $existingExternalId,
        ]);

        $errors = $this->validator->validate($dispositionTwo);
        self::assertCount(1, $errors);

        $error = $errors->get(0);
        self::assertSame(UniqueEntity::NOT_UNIQUE_ERROR, $error->getCode());
    }

    public function testSettingIdenticalExternalIdUsingDifferentOrganisations(): void
    {
        $existingExternalId = $this->getFaker()->externalId();

        $organisationOne = OrganisationFactory::createOne();
        $organisationTwo = OrganisationFactory::createOne();
        DispositionFactory::createOne([
            'organisation' => $organisationOne,
            'externalId' => $existingExternalId,
        ]);
        $dispositionTwo = DispositionFactory::new()->withoutPersisting()->create([
            'organisation' => $organisationTwo,
            'externalId' => $existingExternalId,
        ]);

        $errors = $this->validator->validate($dispositionTwo);
        self::assertCount(0, $errors);
    }

    public function testDateToComparisonIsSkippedWhenDateFromIsNull(): void
    {
        $dossier = WooDecisionFactory::new()->published()->withoutPersisting()->create([
            'dateFrom' => null,
            'dateTo' => PlainDate::create('2026-01-31'),
        ]);

        $errors = $this->validator->validate($dossier, null, [DossierValidationGroup::DETAILS->value]);
        self::assertCount(0, $errors);
    }

    public function testSavingIdenticalExternalIdWithinSameOrganisationFails(): void
    {
        $existingExternalId = $this->getFaker()->externalId();

        $organisation = OrganisationFactory::createOne();
        DispositionFactory::createOne([
            'organisation' => $organisation,
            'externalId' => $existingExternalId,
        ]);

        self::expectException(UniqueConstraintViolationException::class);
        DispositionFactory::createOne([
            'organisation' => $organisation,
            'externalId' => $existingExternalId,
        ]);
    }
}
