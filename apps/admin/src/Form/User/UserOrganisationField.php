<?php

declare(strict_types=1);

namespace Admin\Form\User;

use Shared\Domain\Organisation\Organisation;
use Shared\Service\Security\Role;
use Shared\Service\Security\RoleCollection;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Webmozart\Assert\Assert;

use function is_array;

final class UserOrganisationField
{
    /**
     * Adds the (unmapped) organisation field. When $lockedTo is given the field is fixed to that organisation.
     */
    public static function add(FormInterface $form, ?Organisation $current, ?Organisation $lockedTo): void
    {
        $form->add('organisation', EntityType::class, [
            'class' => Organisation::class,
            'choice_label' => 'name',
            'label' => 'global.organisation',
            'required' => false,
            'placeholder' => '',
            'mapped' => false,
            'disabled' => $lockedTo instanceof Organisation,
            'data' => $lockedTo ?? $current,
            'constraints' => [
                new Callback(static function (mixed $organisation, ExecutionContextInterface $context) use ($form): void {
                    $roles = $form->get('roles')->getNormData();
                    if (! is_array($roles)) {
                        return;
                    }

                    Assert::allIsInstanceOf($roles, Role::class);
                    $roleCollection = new RoleCollection(...$roles);

                    if ($roleCollection->hasOrganisationRole() && ! $organisation instanceof Organisation) {
                        $context->buildViolation('admin.user.organisation.required')->addViolation();
                    }
                }),
            ],
        ]);
    }
}
