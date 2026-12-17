<?php

declare(strict_types=1);

namespace Shared\Domain\Publication\Dossier\Admin;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum DossierActionRequiredFilter: string implements TranslatableInterface
{
    case UPLOAD_REQUIRED = 'upload_required';
    case INCOMPLETE = 'incomplete';
    case WITHDRAWN = 'withdrawn';
    case SUSPENDED = 'suspended';

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans($this->getTranslationKey(), locale: $locale);
    }

    public function getTranslationKey(): string
    {
        return 'admin.dossiers.action_required.' . $this->value;
    }

    /**
     * @return list<self>
     */
    public static function filterCases(): array
    {
        return [
            self::UPLOAD_REQUIRED,
            self::INCOMPLETE,
            self::WITHDRAWN,
            self::SUSPENDED,
        ];
    }
}
