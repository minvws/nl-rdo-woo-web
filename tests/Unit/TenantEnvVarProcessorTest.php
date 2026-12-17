<?php

declare(strict_types=1);

namespace Shared\Tests\Unit;

use Closure;
use Shared\TenantEnvVarProcessor;
use Shared\TenantId;
use Symfony\Component\DependencyInjection\Exception\EnvNotFoundException;

use function array_key_exists;
use function sprintf;

class TenantEnvVarProcessorTest extends UnitTestCase
{
    public function testPrefixedVariableWins(): void
    {
        $processor = new TenantEnvVarProcessor(TenantId::MINFIN);

        $value = $processor->getEnv('tenant', 'REDIS_URL', $this->getEnv([
            'MINFIN_REDIS_URL' => 'redis://minfin',
            'MINVWS_REDIS_URL' => 'redis://minvws',
            'REDIS_URL' => 'redis://shared',
        ]));

        $this->assertSame('redis://minfin', $value);
    }

    public function testFallsBackToUnprefixedVariable(): void
    {
        $processor = new TenantEnvVarProcessor(TenantId::MINFIN);

        $value = $processor->getEnv('tenant', 'REDIS_URL', $this->getEnv([
            'MINVWS_REDIS_URL' => 'redis://minvws',
            'REDIS_URL' => 'redis://shared',
        ]));

        $this->assertSame('redis://shared', $value);
    }

    public function testEmptyPrefixedVariableWins(): void
    {
        $processor = new TenantEnvVarProcessor(TenantId::MINVWS);

        $value = $processor->getEnv('tenant', 'ELASTICSEARCH_USER', $this->getEnv([
            'MINVWS_ELASTICSEARCH_USER' => '',
            'ELASTICSEARCH_USER' => 'elastic',
        ]));

        $this->assertSame('', $value);
    }

    public function testThrowsWhenNeitherVariableExists(): void
    {
        $processor = new TenantEnvVarProcessor(TenantId::MINVWS);

        $this->expectExceptionObject(new EnvNotFoundException('Environment variable not found: "REDIS_URL".'));

        $processor->getEnv('tenant', 'REDIS_URL', $this->getEnv([]));
    }

    /**
     * @param array<string,string> $env
     */
    private function getEnv(array $env): Closure
    {
        return static function (string $name) use ($env): string {
            if (! array_key_exists($name, $env)) {
                throw new EnvNotFoundException(sprintf('Environment variable not found: "%s".', $name));
            }

            return $env[$name];
        };
    }
}
