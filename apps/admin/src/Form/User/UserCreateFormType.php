<?php

declare(strict_types=1);

namespace Admin\Form\User;

use Shared\Service\Security\Authorization\AuthorizationMatrix;
use Shared\Service\Security\Authorization\AuthorizationMatrixFilter;
use Shared\Service\Security\UserRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * @template-extends AbstractType<UserCreateFormType>
 */
class UserCreateFormType extends AbstractType
{
    public function __construct(
        private readonly AuthorizationMatrix $authorizationMatrix,
        private readonly UserRepository $repository,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'admin.user.name',
                'label_attr' => [
                    'class' => 'bhr-label mb-0',
                ],
                'help' => 'admin.user.name_help',
                'empty_data' => '',
                'constraints' => [
                    new Length(min: 1, max: 255),
                ],
            ])
            ->add('roles', HiddenType::class)
            ->add('email', EmailType::class, [
                'label' => 'global.email',
                'help' => 'admin.user.email_help',
                'constraints' => [
                    new NotBlank(),
                    new Email(),
                    new Length(min: 4, max: 180),
                    new Callback($this->validateEmail(...)),
                ],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'admin.user.create.confirm',
            ]);

        $builder->addeventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) {
            $form = $event->getForm();

            $lockedTo = $this->authorizationMatrix->hasFilter('user', 'create', AuthorizationMatrixFilter::ORGANISATION_ONLY)
                ? $this->authorizationMatrix->getActiveOrganisation()
                : null;
            UserOrganisationField::add($form, null, $lockedTo);

            $form->add('roles', RoleType::class, [
                'label' => 'admin.user.roles',
                'help' => 'admin.user.roles_help',
                'constraints' => [
                    new NotBlank(message: 'admin.user.roles.validation'),
                ],
            ]);
        });
    }

    public function validateEmail(string $input, ExecutionContextInterface $context): void
    {
        if ($this->repository->findOneBy(['email' => $input]) !== null) {
            $context->buildViolation('admin.user.email.validation.in_use')
                ->atPath('email')
                ->addViolation();
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // Configure your form options here
        ]);
    }
}
