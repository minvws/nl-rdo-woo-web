<?php

declare(strict_types=1);

namespace Shared\DependencyInjection;

use Override;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Webmozart\Assert\Assert;

class AuthMatrixExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new AuthMatrixConfiguration(), $configs);
        Assert::isArray($config['roles']);

        $container->setParameter('authorization_matrix', $config['roles']);
    }

    #[Override]
    public function getAlias(): string
    {
        return 'auth_matrix';
    }
}
