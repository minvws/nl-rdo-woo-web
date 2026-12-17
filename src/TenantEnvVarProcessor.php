<?php

declare(strict_types=1);

namespace Shared;

use Closure;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\EnvVarProcessorInterface;
use Symfony\Component\DependencyInjection\Exception\EnvNotFoundException;

use function strtoupper;

final readonly class TenantEnvVarProcessor implements EnvVarProcessorInterface
{
    public function __construct(
        #[Autowire(param: 'kernel.tenant_id')]
        private TenantId $tenantId,
    ) {
    }

    public function getEnv(string $prefix, string $name, Closure $getEnv): mixed
    {
        try {
            return $getEnv(strtoupper($this->tenantId->value) . '_' . $name);
        } catch (EnvNotFoundException) {
            return $getEnv($name);
        }
    }

    public static function getProvidedTypes(): array
    {
        return [
            'tenant' => 'string',
        ];
    }
}
