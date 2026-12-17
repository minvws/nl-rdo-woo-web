<?php

declare(strict_types=1);

namespace Admin\Form\Transformer;

use Shared\Service\Security\Role;
use Symfony\Component\Form\DataTransformerInterface;
use Webmozart\Assert\Assert;

final class RoleTransformer implements DataTransformerInterface
{
    /**
     * @return list<Role>
     */
    public function transform(mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        Assert::isArray($value);
        Assert::allString($value);

        $roles = [];
        foreach ($value as $roleValue) {
            $roles[] = Role::from($roleValue);
        }

        return $roles;
    }

    /**
     * @return list<value-of<Role>>
     */
    public function reverseTransform(mixed $value): array
    {
        Assert::isArray($value);
        Assert::allIsInstanceOf($value, Role::class);

        $roleValues = [];
        foreach ($value as $role) {
            $roleValues[] = $role->value;
        }

        return $roleValues;
    }
}
