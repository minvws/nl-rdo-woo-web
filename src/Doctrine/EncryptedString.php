<?php

declare(strict_types=1);

namespace Shared\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDbalType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\SerializationFailed;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\TextType;
use Override;
use Psr\Log\LoggerInterface;
use SensitiveParameter;
use Shared\Service\Encryption\EncryptionServiceInterface;
use Throwable;
use Webmozart\Assert\Assert;

use function strval;

/**
 * This class is a Doctrine type that encrypts and decrypts data transparently. It will encrypt the string and stores
 * it in the database. When the data is retrieved from the database, the encrypted string is decrypted and returned.
 */
#[AsDbalType(name: self::TYPE)]
class EncryptedString extends TextType
{
    public const string TYPE = 'encrypted_string';

    public function __construct(
        private readonly EncryptionServiceInterface $encryptionService,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Override]
    public function convertToDatabaseValue(
        #[SensitiveParameter] $value,
        AbstractPlatform $platform,
    ): ?string {
        if ($value === null) {
            return null;
        }

        try {
            Assert::scalar($value);

            return $this->encryptionService->encrypt(strval($value));
        } catch (Throwable $e) {
            $this->logger->error('cannot convert to database value', [
                'exception' => $e->getMessage(),
            ]);

            throw SerializationFailed::new($value, self::TYPE, $e->getMessage(), $e);
        }
    }

    #[Override]
    public function convertToPHPValue(
        #[SensitiveParameter] $value,
        AbstractPlatform $platform,
    ): ?string {
        $value = parent::convertToPHPValue($value, $platform);

        if ($value === null || $value === '') {
            return null;
        }

        try {
            Assert::scalar($value);

            return $this->encryptionService->decrypt(strval($value));
        } catch (Throwable $e) {
            $this->logger->error('cannot convert to php value', [
                'exception' => $e->getMessage(),
            ]);

            throw ValueNotConvertible::new($value, self::TYPE, previous: $e);
        }
    }

    public function getName(): string
    {
        return self::TYPE;
    }
}
