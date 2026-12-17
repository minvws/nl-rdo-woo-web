<?php

declare(strict_types=1);

namespace Shared\Service\Inventory\Reader;

use DateTimeImmutable;
use Exception;
use Generator;
use InvalidArgumentException;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Judgement;
use Shared\Domain\Publication\Dossier\Type\WooDecision\WooDecision;
use Shared\Domain\Publication\SourceType;
use Shared\Exception\Import\FilenameTooLongException;
use Shared\Exception\Import\ImportException;
use Shared\Exception\Import\InvalidDocumentIdException;
use Shared\Exception\Import\InvalidDocumentIdLengthException;
use Shared\Exception\Import\InvalidFamilyIdException;
use Shared\Exception\Import\InvalidInquiryNumbersException;
use Shared\Exception\Import\InvalidJudgementException;
use Shared\Exception\Import\InvalidLinkException;
use Shared\Exception\Import\InvalidMatterException;
use Shared\Exception\Import\InvalidPublicationContextException;
use Shared\Exception\Import\InvalidRefersToException;
use Shared\Exception\Import\InvalidThreadIdException;
use Shared\Exception\Import\LinkTooLongException;
use Shared\Exception\Import\MatterAndPublicationContextCombinationException;
use Shared\Exception\Import\MissingDocumentIdException;
use Shared\Exception\Import\MissingMatterAndPublicationContextException;
use Shared\Exception\Import\RemarkTooLongException;
use Shared\Exception\Import\UnexpectedRowException;
use Shared\Service\FileReader\ColumnMapping;
use Shared\Service\FileReader\FileReaderInterface;
use Shared\Service\FileReader\ReaderFactoryInterface;
use Shared\Service\Inquiry\InquiryNumbers;
use Shared\Service\Inventory\DocumentMetadata;
use Shared\Service\Inventory\InventoryDataHelper;
use Shared\Service\Inventory\MetadataField;
use Shared\ValueObject\DocumentId;
use Shared\ValueObject\DocumentMatter;
use Shared\ValueObject\DocumentNumber;
use Shared\ValueObject\PlainDate;
use Shared\ValueObject\PublicationContext;
use Webmozart\Assert\Assert;

use function array_map;
use function count;
use function filter_var;
use function intval;
use function is_string;
use function mb_strlen;
use function preg_match;
use function sprintf;
use function str_starts_with;
use function strlen;
use function substr;
use function trim;

use const FILTER_NULL_ON_FAILURE;
use const FILTER_VALIDATE_INT;
use const FILTER_VALIDATE_URL;

class InventoryReader implements InventoryReaderInterface
{
    private const int MAX_FILENAME_LENGTH = 500;
    private const int MAX_REMARK_LENGTH = 1000;
    private const int MAX_LINK_LENGTH = 2048;

    // Family and thread ids are stored in a (signed 32-bit) integer database column
    private const int MAX_INTEGER_VALUE = 2_147_483_647;

    /**
     * @var array<array-key, ColumnMapping>
     */
    private readonly array $mappings;
    private FileReaderInterface $reader;

    public function __construct(
        private readonly ReaderFactoryInterface $readerFactory,
        ColumnMapping ...$mappings,
    ) {
        $this->mappings = $mappings;
    }

    /**
     * @param resource $stream
     *
     * @throws Exception
     */
    public function open($stream): void
    {
        $this->reader = $this->readerFactory->createReader($stream, ...$this->mappings);
    }

    /**
     * @return Generator<InventoryReadItem>
     */
    public function getDocumentMetadataGenerator(WooDecision $dossier): Generator
    {
        $documentPrefix = $dossier->getDocumentPrefix();

        foreach ($this->reader as $rowIdx => $row) {
            unset($row);

            Assert::scalar($rowIdx);
            $rowIdx = intval($rowIdx);

            $documentMetadata = null;
            $exception = null;

            try {
                $documentMetadata = $this->mapRow($rowIdx, $documentPrefix);
            } catch (Exception $exception) {
                // Exception occurred, but we still continue with the next row to discover and report any other errors
                // To not break the generator yield instead of throwing the exception
                if (! $exception instanceof ImportException) {
                    $exception = new UnexpectedRowException($exception);
                }
            }

            yield new InventoryReadItem($documentMetadata, $rowIdx, $exception);
        }
    }

    /**
     * Map a single row of the spreadsheet to DocumentMetadata VO.
     *
     * @throws Exception
     */
    protected function mapRow(int $rowIdx, string $documentPrefix): DocumentMetadata
    {
        $this->assertMatterAndPublicationContextCombinationIsValid($rowIdx);

        $links = $this->getLinks($rowIdx);
        $remark = $this->getRemark($rowIdx);

        // In old documents, it's possible that the link is in the remark column
        if (count($links) === 0 && is_string($remark) && str_starts_with($remark, 'http')) {
            $links = InventoryDataHelper::separateValues($remark, '|');
            $this->validateLinks($links, $rowIdx);
            $remark = null;
        }

        $documentDate = $this->reader->getOptionalDateTime($rowIdx, MetadataField::DATE->value);
        if ($documentDate instanceof DateTimeImmutable) {
            $documentDate = PlainDate::createFromFormat('Y-m-d', $documentDate->format('Y-m-d'));
        }

        return new DocumentMetadata(
            date: $documentDate,
            filename: $this->getFilename($rowIdx),
            familyId: $this->getFamilyId($rowIdx),
            sourceType: SourceType::create($this->reader->getOptionalString($rowIdx, MetadataField::SOURCETYPE->value)),
            grounds: InventoryDataHelper::getGrounds($this->reader->getString($rowIdx, MetadataField::GROUND->value)),
            id: $this->getDocumentId($rowIdx),
            judgement: $this->getJudgement($rowIdx),
            period: null,
            threadId: $this->getThreadId($rowIdx),
            inquiryNumbers: $this->getInquiryNumbers($rowIdx),
            suspended: InventoryDataHelper::isTrue($this->reader->getOptionalString($rowIdx, MetadataField::SUSPENDED->value)),
            links: $links,
            remark: $remark,
            publicationContext: $this->getPublicationContext($rowIdx, $documentPrefix),
            refersTo: $this->getRefersTo($rowIdx, $documentPrefix),
        );
    }

    public function getCount(): int
    {
        return $this->reader->getCount();
    }

    public function hasMatterColumn(): bool
    {
        return $this->reader->hasColumn(MetadataField::MATTER->value);
    }

    /**
     * @return array<array-key, string>
     */
    private function getLinks(int $rowIdx): array
    {
        $links = InventoryDataHelper::separateValues($this->reader->getOptionalString($rowIdx, MetadataField::LINK->value), '|');

        $this->validateLinks($links, $rowIdx);

        return $links;
    }

    private function getRemark(int $rowIdx): ?string
    {
        $remark = $this->reader->getOptionalString($rowIdx, MetadataField::REMARK->value);
        if ($remark !== null && mb_strlen($remark) > self::MAX_REMARK_LENGTH) {
            throw new RemarkTooLongException($rowIdx, self::MAX_REMARK_LENGTH);
        }

        return $remark;
    }

    private function getJudgement(int $rowIdx): Judgement
    {
        $judgement = $this->reader->getString($rowIdx, MetadataField::JUDGEMENT->value);
        if (trim($judgement) === '') {
            return Judgement::NOT_PUBLIC;
        }

        try {
            return Judgement::fromString($judgement);
        } catch (InvalidArgumentException) {
            throw new InvalidJudgementException($rowIdx, $judgement);
        }
    }

    private function getFamilyId(int $rowIdx): ?int
    {
        $familyId = $this->reader->getOptionalString($rowIdx, MetadataField::FAMILY->value);
        if ($familyId === null || trim($familyId) === '') {
            return null;
        }

        return $this->toPositiveInteger($familyId) ?? throw new InvalidFamilyIdException($rowIdx);
    }

    private function getThreadId(int $rowIdx): ?int
    {
        $threadId = $this->reader->getOptionalString($rowIdx, MetadataField::THREADID->value);
        if ($threadId === null || trim($threadId) === '') {
            return null;
        }

        return $this->toPositiveInteger($threadId) ?? throw new InvalidThreadIdException($rowIdx);
    }

    private function toPositiveInteger(string $value): ?int
    {
        return filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => self::MAX_INTEGER_VALUE],
            'flags' => FILTER_NULL_ON_FAILURE,
        ]);
    }

    private function getDocumentId(int $rowIdx): DocumentId
    {
        $rawDocumentId = $this->reader->getString($rowIdx, MetadataField::ID->value);

        try {
            return DocumentId::create($rawDocumentId);
        } catch (InvalidArgumentException $e) {
            match ($e->getCode()) {
                DocumentId::ERROR_EMPTY
                    => throw new MissingDocumentIdException($rowIdx),
                DocumentId::ERROR_INVALID_LENGTH
                    => throw new InvalidDocumentIdLengthException($rowIdx, DocumentId::MIN_LENGTH, DocumentId::MAX_LENGTH),
                default => throw new InvalidDocumentIdException($rowIdx),
            };
        }
    }

    private function getFilename(int $rowIdx): string
    {
        $filename = $this->reader->getString($rowIdx, MetadataField::DOCUMENT->value);
        if (strlen($filename) > self::MAX_FILENAME_LENGTH) {
            throw new FilenameTooLongException($rowIdx, $filename, self::MAX_FILENAME_LENGTH);
        }

        return $filename;
    }

    private function getInquiryNumbers(int $rowIdx): InquiryNumbers
    {
        $inquiryNumbersInput = $this->reader->getOptionalString($rowIdx, MetadataField::INQUIRY_NUMBER->value);
        try {
            $inquiryNumbers = InquiryNumbers::fromCommaSeparatedString($inquiryNumbersInput);
        } catch (InvalidArgumentException) {
            throw new InvalidInquiryNumbersException($rowIdx, $inquiryNumbersInput ?? '');
        }

        return $inquiryNumbers;
    }

    private function getMatter(int $rowIdx): ?DocumentMatter
    {
        $matter = $this->reader->getOptionalString($rowIdx, MetadataField::MATTER->value);
        if ($matter === null || trim($matter) === '') {
            return null;
        }

        try {
            return DocumentMatter::create($matter);
        } catch (InvalidArgumentException) {
            throw new InvalidMatterException($rowIdx);
        }
    }

    private function getPublicationContext(int $rowIdx, string $prefix): PublicationContext
    {
        $publicationContext = $this->reader->getOptionalString($rowIdx, MetadataField::PUBLICATION_CONTEXT->value);

        if ($publicationContext !== null && trim($publicationContext) !== '') {
            try {
                return PublicationContext::fromUnnormalizedString($publicationContext);
            } catch (InvalidArgumentException) {
                throw new InvalidPublicationContextException($rowIdx);
            }
        }

        if ($this->getMatter($rowIdx) instanceof DocumentMatter) {
            // this is a fallback to construct a publicationContext from prefix and matter
            try {
                return PublicationContext::fromUnnormalizedString($prefix . '-' . $this->getMatter($rowIdx)->toString());
            } catch (InvalidArgumentException) {
                throw new InvalidPublicationContextException($rowIdx);
            }
        }

        throw new InvalidPublicationContextException($rowIdx);
    }

    /**
     * @return array<array-key, string>
     */
    private function getRefersTo(int $rowIdx, string $documentPrefix): array
    {
        $referrals = InventoryDataHelper::separateValues(
            $this->reader->getOptionalString($rowIdx, MetadataField::REFERS_TO->value),
        );

        $matter = $this->getMatter($rowIdx);
        if (! $matter instanceof DocumentMatter) {
            return $referrals;
        }

        return array_map(
            function (string $referral) use ($rowIdx, $documentPrefix, $matter): string {
                try {
                    return $this->getLegacyReferral($documentPrefix, $matter, $referral)->toString();
                } catch (InvalidArgumentException) {
                    throw new InvalidRefersToException($rowIdx, $referral);
                }
            },
            $referrals,
        );
    }

    private function getLegacyReferral(
        string $documentPrefix,
        DocumentMatter $defaultMatter,
        string $referral,
    ): DocumentNumber {
        if ($documentPrefix !== '' && str_starts_with($referral, $documentPrefix)) {
            $referral = substr($referral, strlen($documentPrefix) + 1);
        }

        preg_match('/(.*)([-_])(.*)$/', $referral, $matches);
        if (count($matches) === 4) {
            $matter = DocumentMatter::create($matches[1]);
            $documentId = DocumentId::create($matches[3]);
        } else {
            $matter = $defaultMatter;
            $documentId = DocumentId::create($referral);
        }

        return DocumentNumber::fromPublicationContextAndDocumentId(
            PublicationContext::fromUnnormalizedString(sprintf('%s-%s', $documentPrefix, $matter->toString())),
            $documentId,
        );
    }

    private function assertMatterAndPublicationContextCombinationIsValid(int $rowIdx): void
    {
        $matter = $this->reader->getOptionalString($rowIdx, MetadataField::MATTER->value);
        $publicationContext = $this->reader->getOptionalString($rowIdx, MetadataField::PUBLICATION_CONTEXT->value);

        $hasMatter = $matter !== null && trim($matter) !== '';
        $hasPublicationContext = $publicationContext !== null && trim($publicationContext) !== '';

        if (! $hasMatter && ! $hasPublicationContext) {
            throw new MissingMatterAndPublicationContextException($rowIdx);
        }

        if ($hasMatter && $hasPublicationContext) {
            throw new MatterAndPublicationContextCombinationException();
        }
    }

    /**
     * @param array<array-key, string> $links
     */
    private function validateLinks(array $links, int $rowIdx): void
    {
        foreach ($links as $link) {
            if (mb_strlen($link) > self::MAX_LINK_LENGTH) {
                throw new LinkTooLongException($rowIdx, $link, self::MAX_LINK_LENGTH);
            }

            if (! filter_var($link, FILTER_VALIDATE_URL)) {
                throw new InvalidLinkException($rowIdx, $link);
            }
        }
    }
}
