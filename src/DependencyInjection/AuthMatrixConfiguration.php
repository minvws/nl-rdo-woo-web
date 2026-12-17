<?php

declare(strict_types=1);

namespace Shared\DependencyInjection;

use Shared\Service\Security\Authorization\AuthorizationMatrixFilter;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

use function array_column;

class AuthMatrixConfiguration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('auth_matrix');

        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->arrayNode('roles')
                    ->useAttributeAsKey('role')
                    ->arrayPrototype()
                        ->useAttributeAsKey('permission')
                        ->arrayPrototype()
                            ->enumPrototype()
                                ->values(array_column(AuthorizationMatrixFilter::cases(), 'value'))
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
