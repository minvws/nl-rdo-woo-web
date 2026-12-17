<?php

declare(strict_types=1);

namespace Shared\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDbalType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\ConversionException;
use Doctrine\DBAL\Types\Exception\SerializationFailed;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\TextType;
use Override;
use Psr\Log\LoggerInterface;
use SensitiveParameter;
use Shared\Service\Encryption\EncryptionServiceInterface;
use Throwable;
use Webmozart\Assert\Assert;

use function json_decode;
use function json_encode;
use function strval;

use const JSON_THROW_ON_ERROR;

/**
 * This class is a Doctrine type that encrypts and decrypts data transparently. It will convert the given array as a
 * json string and encrypts this string. The encrypted string is stored in the database. When the data is retrieved from
 * the database, the encrypted string is decrypted and converted back to an array.
 */
#[AsDbalType(name: self::TYPE)]
class EncryptedArray extends TextType
{
    public const string TYPE = 'encrypted_array';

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
            $value = json_encode($value, JSON_THROW_ON_ERROR);

            return $this->encryptionService->encrypt($value);
        } catch (Throwable $e) {
            $this->logger->error('cannot convert to database value', [
                'exception' => $e->getMessage(),
            ]);

            throw SerializationFailed::new($value, self::TYPE, $e->getMessage(), $e);
        }
    }

    /**
     * @return mixed|null
     *
     * @throws ConversionException
     */
    #[Override]
    public function convertToPHPValue(
        #[SensitiveParameter] $value,
        AbstractPlatform $platform,
    ): mixed {
        $value = parent::convertToPHPValue($value, $platform);

        if ($value === null || $value === '') {
            return null;
        }

        try {
            Assert::scalar($value);
            $value = $this->encryptionService->decrypt(strval($value));

            return json_decode(strval($value), true);
        } catch (Throwable $e) {
            $this->logger->error('cannot convert to php value', [
                'exception' => $e->getMessage(),
            ]);

            throw ValueNotConvertible::new($value, 'encrypted_array', previous: $e);
        }
    }

    public function getName(): string
    {
        return self::TYPE;
    }
}
