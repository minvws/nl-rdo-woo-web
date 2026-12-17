<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Domain\Publication\Dossier\Admin;

use Shared\Domain\Publication\Dossier\Admin\DossierActionRequiredFilter;
use Shared\Tests\Unit\UnitTestCase;

class DossierActionRequiredFilterTest extends UnitTestCase
{
    public function testFilterCasesReturnsTheFilterOptionsInTheExpectedOrder(): void
    {
        self::assertSame(
            [
                DossierActionRequiredFilter::UPLOAD_REQUIRED,
                DossierActionRequiredFilter::INCOMPLETE,
                DossierActionRequiredFilter::WITHDRAWN,
                DossierActionRequiredFilter::SUSPENDED,
            ],
            DossierActionRequiredFilter::filterCases(),
        );
    }

    public function testGetTranslationKey(): void
    {
        self::assertSame(
            'admin.dossiers.action_required.upload_required',
            DossierActionRequiredFilter::UPLOAD_REQUIRED->getTranslationKey(),
        );
    }
}
