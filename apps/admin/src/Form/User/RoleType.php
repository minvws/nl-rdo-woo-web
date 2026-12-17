<?php

declare(strict_types=1);

namespace Admin\Form\User;

use Admin\Form\Transformer\RoleTransformer;
use Override;
use Shared\Form\ChoiceTypeWithHelp;
use Shared\Service\Security\AssignableRoles;
use Shared\Service\Security\Role;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * This form type is needed since the UserRoleFormType adds user roles dynamically (PRE_SET_DATA event), and we need a
 * transformer on it. Normally, this cannot be done directly (as the form is already build, and transformers are added
 * before the build phase. This is a workaround.
 */
class RoleType extends ChoiceTypeWithHelp
{
    public function __construct(
        private readonly AssignableRoles $assignableRoles,
        TranslatorInterface $translator,
    ) {
        parent::__construct(null, $translator);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);

        $resolver->setDefaults([
            'choices' => function (Options $options): array {
                $choices = [];
                foreach ($this->assignableRoles->getRoles() as $roleValue) {
                    $role = Role::from($roleValue);
                    $choices[$role->descriptionTranslationKey()] = $role;
                }

                return $choices;
            },
            'choice_value' => static function (?Role $role): string {
                if (! $role instanceof Role) {
                    return '';
                }

                return $role->value;
            },
            'choice_help_labels' => $this->createHelp(),
            'multiple' => true,
            'expanded' => true,
        ]);
    }

    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);
        $builder->addModelTransformer(new RoleTransformer());
    }

    /**
     * @param array<string, mixed> $options
     */
    #[Override]
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        parent::finishView($view, $form, $options);

        $sitewideRoles = [];
        foreach (Role::sitewideRoles() as $role) {
            $sitewideRoles[] = $role->value;
        }

        $view->vars['sitewide_roles'] = $sitewideRoles;
    }

    /**
     * @return array<string, string>
     */
    private function createHelp(): array
    {
        $help = [];
        foreach (Role::cases() as $role) {
            $help[$role->value] = $role->helpTranslationKey();
        }

        return $help;
    }
}
