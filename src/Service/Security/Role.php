<?php

declare(strict_types=1);

namespace Shared\Service\Security;

enum Role: string
{
    case TENANT_ADMIN = 'ROLE_TENANT_ADMIN';
    case ORGANISATION_ADMIN = 'ROLE_ORGANISATION_ADMIN';
    case DOSSIER_ADMIN = 'ROLE_DOSSIER_ADMIN';
    case VIEW_ACCESS = 'ROLE_VIEW_ACCESS';
    case CONTENT_ADMIN = 'ROLE_CONTENT_ADMIN';
    case PLATFORM_ADMIN = 'ROLE_PLATFORM_ADMIN';

    /**
     * @return list<self>
     */
    public static function organisationRoles(): array
    {
        $roles = [];
        foreach (self::cases() as $role) {
            if ($role->isOrganisationRole()) {
                $roles[] = $role;
            }
        }

        return $roles;
    }

    /**
     * @return list<self>
     */
    public static function sitewideRoles(): array
    {
        $roles = [];
        foreach (self::cases() as $role) {
            if ($role->isSitewideRole()) {
                $roles[] = $role;
            }
        }

        return $roles;
    }

    public function assignPrefix(): string
    {
        return match ($this) {
            self::TENANT_ADMIN => 'role_tenant_admin',
            self::ORGANISATION_ADMIN => 'role_organisation_admin',
            self::DOSSIER_ADMIN => 'role_dossier_admin',
            self::VIEW_ACCESS => 'role_view_access',
            self::CONTENT_ADMIN => 'role_content_admin',
            self::PLATFORM_ADMIN => 'role_platform_admin',
        };
    }

    public function descriptionTranslationKey(): string
    {
        return match ($this) {
            self::TENANT_ADMIN => 'admin.user.role.tenant_admin',
            self::ORGANISATION_ADMIN => 'admin.user.role.organisation_admin',
            self::DOSSIER_ADMIN => 'admin.user.role.decision_admin',
            self::VIEW_ACCESS => 'admin.user.role.read_only',
            self::CONTENT_ADMIN => 'admin.user.role.content_admin',
            self::PLATFORM_ADMIN => 'admin.user.role.platform_admin',
        };
    }

    public function helpTranslationKey(): string
    {
        return match ($this) {
            self::TENANT_ADMIN => 'admin.user.role.tenant_admin.desc',
            self::ORGANISATION_ADMIN => 'admin.user.role.organisation_admin.desc',
            self::DOSSIER_ADMIN => 'admin.user.role.decision_admin.desc',
            self::VIEW_ACCESS => 'admin.user.role.read_only.desc',
            self::CONTENT_ADMIN => 'admin.user.role.content_admin.desc',
            self::PLATFORM_ADMIN => 'admin.user.role.platform_admin.desc',
        };
    }

    public function isOrganisationRole(): bool
    {
        return match ($this) {
            self::ORGANISATION_ADMIN, self::DOSSIER_ADMIN, self::VIEW_ACCESS => true,
            self::TENANT_ADMIN, self::CONTENT_ADMIN, self::PLATFORM_ADMIN => false,
        };
    }

    public function isSitewideRole(): bool
    {
        return match ($this) {
            self::TENANT_ADMIN, self::CONTENT_ADMIN, self::PLATFORM_ADMIN => true,
            self::ORGANISATION_ADMIN, self::DOSSIER_ADMIN, self::VIEW_ACCESS => false,
        };
    }
}
