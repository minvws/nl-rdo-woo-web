<?php

declare(strict_types=1);

namespace Shared\Service\Worker\Pdf\Tools\Pdftk;

use Psr\Http\Message\StreamInterface;
use Shared\Service\ProcessFactory;
use Webmozart\Assert\Assert;

use function fclose;
use function preg_match;

use const PREG_UNMATCHED_AS_NULL;

class PdftkService
{
    public const string PDFTK_PATH = '/usr/bin/pdftk';
    public const string INPUT_FROM_STDIN = '-';
    public const string OUTPUT_TO_STDOUT = '-';

    public function __construct(
        private readonly ProcessFactory $processFactory,
    ) {
    }

    public function extractPage(StreamInterface $source, int $pageNr): PdftkPageExtractResult
    {
        $params = [self::PDFTK_PATH, self::INPUT_FROM_STDIN, 'cat', (string) $pageNr, 'output', self::OUTPUT_TO_STDOUT];

        $resource = $source->detach();
        Assert::resource($resource);

        try {
            $process = $this->processFactory->create($params);
            $process->setInput($resource);
            $exitCode = $process->run();
        } finally {
            fclose($resource);
        }

        return new PdftkPageExtractResult(
            exitCode: $exitCode,
            params: $params,
            errorMessage: $process->isSuccessful() ? null : $process->getErrorOutput(),
            pageNr: $pageNr,
            pageContents: $process->isSuccessful() ? $process->getOutput() : null,
        );
    }

    public function extractNumberOfPages(StreamInterface $source): PdftkPageCountResult
    {
        $params = [self::PDFTK_PATH, self::INPUT_FROM_STDIN, 'dump_data'];

        $resource = $source->detach();
        Assert::resource($resource);

        try {
            $process = $this->processFactory->create($params);
            $process->setInput($resource);
            $exitCode = $process->run();
        } finally {
            fclose($resource);
        }

        if ($process->isSuccessful()) {
            $result = preg_match('/NumberOfPages: (\d+)/', $process->getOutput(), $matches, PREG_UNMATCHED_AS_NULL);
            if ($result === false || $result === 0) {
                throw PdftkRuntimeException::noPageCountResultFound();
            }

            $numberOfPages = (int) $matches[1];
        }

        return new PdftkPageCountResult(
            exitCode: $exitCode,
            params: $params,
            errorMessage: $process->isSuccessful() ? null : $process->getErrorOutput(),
            numberOfPages: $numberOfPages ?? null,
        );
    }
}
