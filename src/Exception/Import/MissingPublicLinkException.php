<?php

declare(strict_types=1);

namespace Shared\Exception\Import;

final class MissingPublicLinkException extends ImportException
{
    public const string MESSAGE_KEY = 'publication.dossier.error.missing_public_link';

    public function __construct()
    {
        parent::__construct('A public link is required for an already public document');
    }

    public function getMessageKey(): string
    {
        return self::MESSAGE_KEY;
    }
}
