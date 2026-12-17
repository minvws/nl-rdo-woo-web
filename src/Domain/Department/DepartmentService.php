<?php

declare(strict_types=1);

namespace Shared\Domain\Department;

use Shared\Domain\Department\Department as DepartmentEntity;
use Shared\Domain\Department\ViewModel\Department;
use Shared\Domain\Department\ViewModel\DepartmentViewFactory;
use Shared\Service\Security\Authorization\AuthorizationMatrix;
use Shared\Service\Security\Authorization\AuthorizationMatrixFilter;

use function array_all;
use function in_array;

readonly class DepartmentService
{
    public function __construct(
        private DepartmentRepository $repository,
        private DepartmentViewFactory $departmentViewFactory,
        private AuthorizationMatrix $authorizationMatrix,
    ) {
    }

    /**
     * @return list<Department>
     */
    public function getPublicDepartments(): array
    {
        return $this->departmentViewFactory->makeCollection($this->repository->getAllPublicDepartments());
    }

    public function userCanEditLandingpage(DepartmentEntity $department): bool
    {
        $matches = $this->authorizationMatrix->getAuthorizedMatches('department_landing_page', 'update');
        if ($matches === []) {
            return false;
        }

        $isRestrictedToOrganisation = array_all(
            $matches,
            static function (array $filters): bool {
                return in_array(AuthorizationMatrixFilter::ORGANISATION_ONLY->value, $filters, true);
            },
        );
        if ($isRestrictedToOrganisation) {
            return $this->authorizationMatrix->getActiveOrganisation()->hasDepartment($department);
        }

        return true;
    }
}
