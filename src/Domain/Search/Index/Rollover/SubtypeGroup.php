<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Rollover;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function sprintf;

enum SubtypeGroup: string implements TranslatableInterface
{
    case MAIN_DOCUMENT = 'main_document';
    case ATTACHMENT = 'attachment';
    case DOCUMENT = 'document';

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans(sprintf('elastic.subtype.%s', $this->value), locale: $locale);
    }
}
