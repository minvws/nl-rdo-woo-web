<?php

declare(strict_types=1);

namespace Shared\Tests\Integration\Domain\Publication\Dossier\Type\Advice;

use Shared\ApplicationId;
use Shared\Domain\Publication\Dossier\Type\Advice\AdviceRepository;
use Shared\Tests\Factory\Publication\Dossier\Type\Advice\AdviceFactory;
use Shared\Tests\Integration\AdminApplication;
use Shared\Tests\Integration\SharedWebTestCase;
use Shared\ValueObject\PlainDate;

final class AdviceRepositoryTest extends SharedWebTestCase
{
    use AdminApplication;

    public function testGetSearchResultViewModel(): void
    {
        $dossier = AdviceFactory::createOne([
            'dateFrom' => PlainDate::today(),
        ]);

        $result = self::fromContainer(AdviceRepository::class)
            ->getSearchResultViewModel(
                $dossier->getDocumentPrefix(),
                $dossier->getDossierNumber(),
                ApplicationId::PUBLIC,
            );

        self::assertNotNull($result);
        self::assertEquals($dossier->getDossierNumber(), $result->dossierNumber);
    }
}
