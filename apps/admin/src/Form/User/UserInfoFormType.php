<?php

declare(strict_types=1);

namespace Admin\Form\User;

use Shared\Service\Security\Authorization\AuthorizationMatrix;
use Shared\Service\Security\Authorization\AuthorizationMatrixFilter;
use Shared\Service\Security\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * @template-extends AbstractType<UserInfoFormType>
 */
class UserInfoFormType extends AbstractType
{
    public function __construct(
        private readonly AuthorizationMatrix $authorizationMatrix,
    ) {
    }

    /**
     * @param array{data: User} $options
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'admin.user.name',
                'empty_data' => '',
                'help' => 'admin.user.name_help',
                'constraints' => [
                    new Length(min: 1, max: 255),
                ],
            ])
            ->add('email', EmailType::class, [
                'disabled' => true,
                'label' => 'global.email',
                'help' => 'admin.user.email_help',
            ])
            ->add('roles', HiddenType::class)
            ->add('submit', SubmitType::class, [
                'label' => 'global.save',
            ]);

        $builder->addeventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) {
            $form = $event->getForm();

            $lockedTo = $this->authorizationMatrix->hasFilter('user', 'update', AuthorizationMatrixFilter::ORGANISATION_ONLY)
                ? $this->authorizationMatrix->getActiveOrganisation()
                : null;
            $data = $event->getData();
            UserOrganisationField::add($form, $data instanceof User ? $data->getOrganisation() : null, $lockedTo);

            $form->add('roles', RoleType::class, [
                'label' => false,
                'constraints' => [
                    new NotBlank(message: 'admin.user.roles.validation'),
                ],
            ]);
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}
