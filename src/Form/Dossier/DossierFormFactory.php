<?php

declare(strict_types=1);

namespace Shared\Form\Dossier;

use Shared\Service\Security\Authorization\AuthorizationMatrix;
use Symfony\Component\Form\FormBuilderInterface;

readonly class DossierFormFactory
{
    public function __construct(
        private AuthorizationMatrix $authorizationMatrix,
    ) {
    }

    public function for(FormBuilderInterface $builder): DossierForm
    {
        return new DossierForm($builder, $this->authorizationMatrix);
    }
}
