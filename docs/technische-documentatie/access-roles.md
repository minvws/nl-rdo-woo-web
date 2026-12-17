# Woo Publication Platform Authorization matrix

<!-- TOC -->
- [Woo Publication Platform Authorization matrix](#woo-publication-platform-authorization-matrix)
  - [ROLE_TENANT_ADMIN](#role_tenant_admin)
  - [ROLE_ORGANISATION_ADMIN](#role_organisation_admin)
  - [ROLE_DOSSIER_ADMIN](#role_dossier_admin)
  - [ROLE_VIEW_ACCESS](#role_view_access)
  - [ROLE_CONTENT_ADMIN](#role_content_admin)
  - [ROLE_PLATFORM_ADMIN](#role_platform_admin)
  - [ROLE_API_CLIENT](#role_api_client)
<!-- TOC -->

[auth_matrix.yaml](../../config/packages/auth_matrix.yaml) is the source of truth. The tables below are a rendering of
it; where the two disagree, the YAML wins and this document needs fixing.

Each role lists its permissions as `prefix.permission`, each with the filters that apply to it. A permission that is not
listed is not granted. Filters are supplementary checks on the entities a role may reach:
`organisation_only` restricts access to entities in the user's own organisation, and `published_dossiers` /
`unpublished_dossiers` restrict it by dossier state.

## ROLE_TENANT_ADMIN

The `(un)published_dossiers` filters on the inquiry permissions are needed to filter the dossier selection during
linking.

| **Permission**                 | **Filters**                               |
|--------------------------------|-------------------------------------------|
| user.create                    |                                           |
| user.read                      |                                           |
| user.update                    |                                           |
| tenant_admin.read              |                                           |
| tenant_admin.update            |                                           |
| role_tenant_admin.assign       |                                           |
| role_organisation_admin.assign |                                           |
| role_dossier_admin.assign      |                                           |
| role_view_access.assign        |                                           |
| role_content_admin.assign      |                                           |
| role_platform_admin.assign     |                                           |
| department.create              |                                           |
| department.read                |                                           |
| department.update              |                                           |
| department_landing_page.update |                                           |
| subject.create                 |                                           |
| subject.read                   |                                           |
| subject.update                 |                                           |
| dossier.create                 | published_dossiers, unpublished_dossiers  |
| dossier.read                   | published_dossiers, unpublished_dossiers  |
| dossier.update                 | published_dossiers, unpublished_dossiers  |
| dossier.delete                 | published_dossiers, unpublished_dossiers  |
| dossier.execute                | published_dossiers, unpublished_dossiers  |
| document.create                | published_dossiers, unpublished_dossiers  |
| document.read                  | published_dossiers, unpublished_dossiers  |
| document.update                | published_dossiers, unpublished_dossiers  |
| document.delete                | published_dossiers, unpublished_dossiers  |
| organisation.create            |                                           |
| organisation.read              |                                           |
| organisation.update            |                                           |
| organisation.switch            |                                           |
| inquiry.create                 | published_dossiers, unpublished_dossiers  |
| inquiry.read                   | published_dossiers, unpublished_dossiers  |
| inquiry.update                 | published_dossiers, unpublished_dossiers  |
| balie.read                     |                                           |
| admin.read                     |                                           |
| upload.create                  |                                           |

## ROLE_ORGANISATION_ADMIN

| **Permission**                 | **Filters**       |
|--------------------------------|-------------------|
| user.create                    | organisation_only |
| user.read                      | organisation_only |
| user.update                    | organisation_only |
| user.delete                    | organisation_only |
| role_organisation_admin.assign |                   |
| role_dossier_admin.assign      |                   |
| role_view_access.assign        |                   |
| department.read                | organisation_only |
| department_landing_page.update | organisation_only |
| subject.create                 |                   |
| subject.read                   |                   |
| subject.update                 |                   |
| dossier_number.update          |                   |
| inquiry.create                 |                   |
| inquiry.read                   |                   |
| inquiry.update                 |                   |
| balie.read                     |                   |
| upload.create                  |                   |

## ROLE_DOSSIER_ADMIN

| **Permission**  | **Filters**                               |
|-----------------|-------------------------------------------|
| dossier.create  | published_dossiers, unpublished_dossiers  |
| dossier.read    | published_dossiers, unpublished_dossiers  |
| dossier.update  | published_dossiers, unpublished_dossiers  |
| dossier.delete  | unpublished_dossiers                      |
| document.create | published_dossiers, unpublished_dossiers  |
| document.read   | published_dossiers, unpublished_dossiers  |
| document.update | published_dossiers, unpublished_dossiers  |
| document.delete | unpublished_dossiers                      |
| inquiry.create  |                                           |
| inquiry.read    |                                           |
| inquiry.update  |                                           |
| balie.read      |                                           |
| upload.create   |                                           |

## ROLE_VIEW_ACCESS

| **Permission** | **Filters**                               |
|----------------|-------------------------------------------|
| dossier.read   | published_dossiers, unpublished_dossiers  |
| document.read  | published_dossiers                        |
| inquiry.read   |                                           |
| balie.read     |                                           |

## ROLE_CONTENT_ADMIN

| **Permission**                 | **Filters** |
|--------------------------------|-------------|
| content_page.read              |             |
| content_page.update            |             |
| department_landing_page.read   |             |
| department_landing_page.update |             |
| balie.read                     |             |
| upload.create                  |             |

## ROLE_PLATFORM_ADMIN

| **Permission**         | **Filters**                               |
|------------------------|-------------------------------------------|
| dossier.administration | published_dossiers, unpublished_dossiers  |
| inquiry.administration | published_dossiers, unpublished_dossiers  |
| balie.read             |                                           |
| stat.read              |                                           |
| elastic.create         |                                           |
| elastic.read           |                                           |
| elastic.update         |                                           |
| elastic.delete         |                                           |
| data_check.read        |                                           |

## ROLE_API_CLIENT

`ROLE_API_CLIENT` is the role granted to Publication API clients; see [dossier-types.md](dossier-types.md).

| **Permission** | **Filters**          |
|----------------|----------------------|
| dossier.create | unpublished_dossiers |
| dossier.read   | unpublished_dossiers |
| dossier.update | unpublished_dossiers |
