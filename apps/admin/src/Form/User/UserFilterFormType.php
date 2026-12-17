<?php

declare(strict_types=1);

namespace Admin\Form\User;

use Override;
use Shared\Domain\Organisation\Organisation;
use Shared\Domain\Organisation\OrganisationRepository;
use Shared\Service\Security\Role;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @template-extends AbstractType<array<string, mixed>>
 */
class UserFilterFormType extends AbstractType
{
    public const string SITEWIDE_ONLY = 'sitewide';
    public const string STATUS_ACTIVE = 'active';
    public const string STATUS_DEACTIVATED = 'deactivated';

    public function __construct(
        private readonly OrganisationRepository $organisationRepository,
    ) {
    }

    /**
     * @param array{locked_organisation: ?Organisation} $options
     */
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $lockedOrganisation = $options['locked_organisation'];

        $builder
            ->add('q', TextType::class, [
                'label' => 'admin.user.filter.search.label',
                'required' => false,
                'attr' => [
                    'class' => 'w-full',
                    'placeholder' => 'admin.user.filter.search.placeholder',
                ],
            ])
            ->add('organisation', ChoiceType::class, [
                'label' => 'global.organisation',
                'required' => false,
                'placeholder' => 'admin.user.filter.all',
                'choices' => $lockedOrganisation instanceof Organisation
                    ? $this->organisationChoices([$lockedOrganisation])
                    : [
                        'admin.user.filter.sitewide_only' => self::SITEWIDE_ONLY,
                        ...$this->organisationChoices($this->organisationRepository->getAllSortedByName()),
                    ],
                'disabled' => $lockedOrganisation instanceof Organisation,
                'data' => $lockedOrganisation?->getId()->toRfc4122(),
            ])
            ->add('role', ChoiceType::class, [
                'label' => 'admin.global.roles',
                'required' => false,
                'placeholder' => 'admin.user.filter.all',
                'choices' => $this->roleChoices(),
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'admin.user.filter.status',
                'required' => false,
                'placeholder' => 'admin.user.filter.all',
                'choices' => [
                    'admin.user.filter.active' => self::STATUS_ACTIVE,
                    'admin.user.deactivated' => self::STATUS_DEACTIVATED,
                ],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'admin.user.filter.apply',
            ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET',
            'csrf_protection' => false,
            'locked_organisation' => null,
        ]);
        $resolver->setAllowedTypes('locked_organisation', ['null', Organisation::class]);
    }

    #[Override]
    public function getBlockPrefix(): string
    {
        return '';
    }

    /**
     * @param iterable<Organisation> $organisations
     *
     * @return array<string, string>
     */
    private function organisationChoices(iterable $organisations): array
    {
        $choices = [];
        foreach ($organisations as $organisation) {
            $choices[$organisation->getName()] = $organisation->getId()->toRfc4122();
        }

        return $choices;
    }

    /**
     * @return array<string, string>
     */
    private function roleChoices(): array
    {
        $choices = [];
        foreach (Role::cases() as $role) {
            $choices[$role->descriptionTranslationKey()] = $role->value;
        }

        return $choices;
    }
}
