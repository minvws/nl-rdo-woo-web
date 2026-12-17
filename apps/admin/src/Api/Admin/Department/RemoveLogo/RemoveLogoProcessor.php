<?php

declare(strict_types=1);

namespace Admin\Api\Admin\Department\RemoveLogo;

use ApiPlatform\Metadata\Exception\AccessDeniedException;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Shared\Domain\Department\Department;
use Shared\Domain\Department\DepartmentFileService;
use Shared\Domain\Department\DepartmentService;
use Webmozart\Assert\Assert;

final readonly class RemoveLogoProcessor implements ProcessorInterface
{
    public function __construct(
        private DepartmentFileService $departmentFileService,
        private DepartmentService $departmentService,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = [])
    {
        unset($operation, $uriVariables, $context);

        $department = $data;
        Assert::isInstanceOf($department, Department::class);

        if (! $this->departmentService->userCanEditLandingpage($department)) {
            throw new AccessDeniedException('Access Denied.');
        }

        $this->departmentFileService->removeDepartmentLogo($department);
    }
}
