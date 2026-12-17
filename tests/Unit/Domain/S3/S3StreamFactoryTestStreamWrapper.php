<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Domain\S3;

use org\bovigo\vfs\vfsStreamWrapper;

use function str_replace;

final class S3StreamFactoryTestStreamWrapper extends vfsStreamWrapper
{
    public static ?string $openedPath = null;
    public static ?string $openedMode = null;
    public static bool $failOpen = false;

    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- Required by PHP's stream-wrapper protocol.
    public function stream_open($path, $mode, $options, $openedPath)
    {
        self::$openedPath = $path;
        self::$openedMode = $mode;

        if (self::$failOpen) {
            return false;
        }

        return parent::stream_open(str_replace('s3://', 'vfs://', $path), $mode, $options, $openedPath);
    }
}
