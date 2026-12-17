# Tenants

<!-- TOC -->
- [Existing tenants](#existing-tenants)
- [Before we start](#before-we-start)
- [Registering the tenant id](#registering-the-tenant-id)
- [Tenant directory layout](#tenant-directory-layout)
- [Translations](#translations)
- [Styling and assets](#styling-and-assets)
- [Tenant specific documentation](#tenant-specific-documentation)
- [Local development](#local-development)
- [Requesting environments for a new tenant](#requesting-environments-for-a-new-tenant)
<!-- TOC -->

## Existing tenants

The `TenantId` enum in [src/TenantId.php](../../src/TenantId.php) is the source of truth for the
tenants that exist. Check the enum rather than any list in this document: it is the only place that
is guaranteed to be up to date.

## Before we start

We collect the following information before touching any code. Most of it has to come from the
organisation that is going to use the tenant, or from whoever requested the tenant.

- **The official abbreviation of the organisation.** Use the official list of ministries as the
  reference: [Rijksoverheid — ministeries](https://www.rijksoverheid.nl/ministeries) and the TOOI
  value list
  [rwc_ministeries_compleet](https://standaarden.overheid.nl/tooi/waardelijsten/expression?lijst_uri=https%3A%2F%2Fidentifier.overheid.nl%2Ftooi%2Fset%2Frwc_ministeries_compleet%2F6).
- **The tenant id.** The convention is `min<abbreviation>`, so `MINOCW` as the enum case name and
  `minocw` as its value. The `min` prefix is kept even though it is redundant for ministries: it
  leaves room to support tenants that are not ministries in the future without name conflicts.
- **The texts for the translations.** See [Translations](#translations) for the keys that have to be
  filled in. If the organisation cannot supply texts yet, we use the placeholder texts from the
  [Translations](#translations) script; the organisation can deliver its own texts later, before
  going to production.
- **Whether a custom (hero) header is needed.** This is not required to get a tenant running and can
  be picked up later as a separate ticket.

This document mainly covers adding the tenant to the application. It does not cover running the new
tenant locally, see [Local development](#local-development). Setting up the remote environments is a
separate step that comes afterwards, done through a Zammad ticket per environment, see
[Requesting environments for a new tenant](#requesting-environments-for-a-new-tenant).

## Registering the tenant id

Adding the tenant id to the [TenantId](../../src/TenantId.php) enum is the first code change. The
enum is snapshot tested by [TenantIdTest](../../tests/Unit/Domain/TenantIdTest.php), so the snapshots
in [tests/Unit/Domain/\_\_snapshots\_\_/](../../tests/Unit/Domain/__snapshots__/) have to be updated
along with it. Working through the test is the quickest way to confirm the change lands as intended.

1. **Run the test before changing anything**, to confirm we start from a green state:

   ```shell
   task composer:script:test -- --filter TenantIdTest
   ```

2. **Add the new case to the enum**, keeping the existing style — one case per tenant, uppercase case
   name, lowercase value:

   ```php
   case MINOCW = 'minocw';
   ```

   Append the new case at the end of the list, so existing tenants keep their position in
   `TenantId::cases()` and the snapshot diff stays small.

3. **Run the test again and watch it fail.** The two snapshot assertions now no longer match, which
   is exactly what we want to see: it proves the snapshots really cover the enum.

   ```shell
   task composer:script:test -- --filter TenantIdTest
   ```

4. **Update the snapshots:**

   ```shell
   task composer:script:update-test-snapshots -- --filter TenantIdTest
   ```

   Review the resulting diff. Only the new tenant should be added: to
   `TenantIdTest__testTenantId__1.yml` (name and value) and to the comma-separated list in
   `TenantIdTest__testTenantIdAsString__1.txt`. Any other change means the enum change was not
   purely additive.

5. **Run the test once more.** It should now pass:

   ```shell
   task composer:script:test -- --filter TenantIdTest
   ```

6. **Run all checks**, because more than this one test depends on the set of tenants (for example
   [TenantsJsonTest](../../tests/Unit/Domain/TenantsJsonTest.php), which fails until the tenant is
   also added to `tenants/tenants.json`, see [Styling and assets](#styling-and-assets)):

   ```shell
   task composer:script:checkall
   ```

## Tenant directory layout

Everything that is specific to a tenant lives in `tenants/<tenant_id>/`, where `<tenant_id>` is the
lowercase enum value. A minimal tenant consists of two files; use
[tenants/minbuza/](../../tenants/minbuza/) as a reference.

```text
tenants/
├── tenants.json                          # the list of tenants, see Styling and assets
└── <tenant_id>/
    ├── assets/
    │   └── styles/
    │       └── public.css                # tenant specific CSS, see Styling and assets
    └── translations/
        └── messages+intl-icu.nl.yaml     # tenant specific texts, see Translations
```

The paths inside `<tenant_id>/` are wired up by convention; there is no registry to add the tenant
to:

- `config/` is optional, and loaded by `Kernel::getTenantConfigDir()` in
  [src/Kernel.php](../../src/Kernel.php) when it exists.
- `translations/` is the `default_path` in
  [config/packages/translation.yaml](../../config/packages/translation.yaml) (and the same file
  under [apps/publication_api/](../../apps/publication_api/config/packages/translation.yaml)).
- `assets/styles/public.css` is the exception: the tenant has to be listed in
  [tenants/tenants.json](../../tenants/tenants.json) before Vite builds it, see
  [Styling and assets](#styling-and-assets).

A tenant may contain more than this. `minvws`, for example, also has `config/`, `src/` and `tests/`
for its Covid-19 search theme, legacy controllers, data fixtures and audit loggers. None of that is
needed to get a new tenant running.

One required file lives outside `tenants/`: the Sphinx config for the tenant's user manual, see
[Tenant specific documentation](#tenant-specific-documentation).

### Environment variables

A new tenant needs no config of its own. The shared [config/services.yaml](../../config/services.yaml)
and [config/packages/doctrine.yaml](../../config/packages/doctrine.yaml) read every tenant setting
as `[<TENANT>_]<NAME>`, and the Elasticsearch index prefix defaults to `<tenant_id>-`. See
[environment-settings.md](environment-settings.md#tenants-and-applications).

### Running the scripts

All scripts in this document write paths relative to the current directory, so run them from the
root of the repository. Save a script to a file and run it with `TENANT_ID` set to the new tenant,
for example `TENANT_ID=minocw sh scaffold-translations.sh`. Do not paste the scripts into an
interactive shell: `set -eu` would stay active in that shell and close it on the next failing
command.

## Translations

The shared translations live in [translations/](../../translations/); the tenant catalogue only
overrides the handful of keys that name the organisation. See
[translations.md](translations.md) for the general translation setup, and
[tenants/minbuza/](../../tenants/minbuza/translations/messages+intl-icu.nl.yaml) for a filled-in
example.

| Key                                | Where it shows up                                                           |
|------------------------------------|-----------------------------------------------------------------------------|
| `global.domain_title`              | the `<title>` of every public page                                          |
| `global.meta_description`          | the `<meta name="description">` of every public page                        |
| `admin.global.platform_title`      | the heading on the printable credentials page in the admin                  |
| `public.intro.label.oga`           | the first line of the `<h1>` on the public home page                        |
| `public.intro.description.oga`     | no longer referenced by any template; kept for parity between tenants       |
| `public.global.logo.text`          | the text next to the logo in the public header                              |
| `public.department.description`    | the intro on the public department page                                     |
| `public.browse.facets.description` | the intro above the public search filters; rendered raw, so HTML is allowed |

The wording is the same for every tenant; only the name of the organisation differs. The script
below writes the catalogue. Set `ORGANISATION` to the full official name and `DOMAIN_TITLE` to the
short name the organisation wants to be known by on the platform. For MinBuZa those are
`Ministerie van Buitenlandse Zaken` and `OpenBZ`.

```bash
#!/bin/sh

set -eu

TENANT_ID=${TENANT_ID:?TENANT_ID must be set}
ORGANISATION=${ORGANISATION:?ORGANISATION must be set}
DOMAIN_TITLE=${DOMAIN_TITLE:?DOMAIN_TITLE must be set}

TENANT_LOWER=$(printf '%s' "$TENANT_ID" | tr '[:upper:]' '[:lower:]')

TENANT_DIR="tenants/${TENANT_LOWER}/translations"
mkdir -p "$TENANT_DIR"

cat > "$TENANT_DIR/messages+intl-icu.nl.yaml" << EOF
global.domain_title: "${DOMAIN_TITLE}"
global.meta_description: "Op deze website vindt u interne informatie van het ${ORGANISATION}. Deze informatie is openbaar gemaakt om inzicht te geven in de werkzaamheden en beslissingen van het ministerie."
admin.global.platform_title: "Beheer platform woo-publicaties ${ORGANISATION}"
public.intro.label.oga: "${DOMAIN_TITLE}"
public.intro.description.oga: "Openbaar gemaakte informatie door het ${ORGANISATION}"
public.global.logo.text: "${ORGANISATION}"
public.department.description: "Op dit platform vindt u informatie die openbaar is gemaakt op grond van de Wet open overheid door het ${ORGANISATION} en aan haar verwante (zelfstandig) bestuursorganen. Het platform zal de komende periode aangevuld worden met meer informatie."
public.browse.facets.description: "Op dit platform vindt u informatie die openbaar is gemaakt op grond van de <a href='https://www.rijksoverheid.nl/onderwerpen/wet-open-overheid-woo'>Wet open overheid (Woo)</a> door het ${ORGANISATION} en aan haar verwante (zelfstandig) bestuursorganen. Het platform zal de komende periode aangevuld worden met meer informatie."
EOF
```

These are placeholder texts, good enough to get the tenant running. We replace them with the texts
the organisation supplies before the tenant goes to production. The texts assume a ministry (`het
${ORGANISATION}`, `het ministerie`), so they have to be reworded for a tenant that is not one.

## Styling and assets

Every tenant needs its own `assets/styles/public.css`, even when it has nothing to override. The
public layout loads it unconditionally through `vite_entry_link_tags('tenant-' ~ TENANT_ID ~
'-public')` in [templates/public/base.html.twig](../../templates/public/base.html.twig), so a
missing stylesheet breaks the public site.

Two things about this file are easy to get wrong:

- It is **not** picked up by convention, unlike the config and translations. Add the tenant id to
  [tenants/tenants.json](../../tenants/tenants.json):

  ```json
  ["minvws", "minfin", "minbuza", "minocw", "<tenant_id>"]
  ```

  [vite.config.mts](../../vite.config.mts) turns that list into the Rollup entries, so the entry name
  `tenant-<tenant_id>-public` and the path to the stylesheet follow from the id; there is nothing
  else to register. The same list feeds the `ALL_TENANTS` var in
  [Taskfile.dist.yml](../../Taskfile.dist.yml), so a tenant missing here is also skipped by tasks
  that loop over all tenants, such as `docs:build:package`.
  [TenantsJsonTest](../../tests/Unit/Domain/TenantsJsonTest.php) fails when the list and the
  `TenantId` enum disagree.

- It may **not** be empty. Vite drops empty CSS assets, which breaks the entrypoint mapping of
  `vite-plugin-symfony`. The `--tenant` marker in the scaffold below exists to keep the built file
  non-empty; leave it in place even once the tenant has real overrides.

The script below writes the baseline stylesheet, the same one every tenant without style overrides
uses:

```bash
#!/bin/sh

set -eu

TENANT_ID=${TENANT_ID:?TENANT_ID must be set}

TENANT_LOWER=$(printf '%s' "$TENANT_ID" | tr '[:upper:]' '[:lower:]')

TENANT_DIR="tenants/${TENANT_LOWER}/assets/styles"
mkdir -p "$TENANT_DIR"

cat > "$TENANT_DIR/public.css" << EOF
/*
 * Tenant-specific overrides of theme variables for ${TENANT_LOWER}. Every tenant has
 * a stylesheet so it can be loaded unconditionally (see
 * templates/public/base.html.twig). The --tenant marker keeps the built file
 * non-empty: Vite drops empty CSS assets, which breaks the entrypoint
 * mapping of vite-plugin-symfony.
 */

:root {
    --tenant: '${TENANT_LOWER}';
}
EOF
```

Anything the tenant wants to look different goes in the same `:root` block, as an override of a
theme variable from [assets/styles/public/theme.css](../../assets/styles/public/theme.css). The
rules are unlayered on purpose: that is what makes them win over the Tailwind theme layer. The only
tenant doing this today is `minbuza`, which points `--img-woo-hero` at its own image:

```css
:root {
    --tenant: 'minbuza';
    --img-woo-hero: url(/public/img/public/hero/hero-vlaggen-eu-raad-brussel.jpeg);
}
```

## Tenant specific documentation

The gebruikershandleiding in [docs/gebruikershandleiding/](../gebruikershandleiding/) is written once
and built once per tenant with Sphinx, so every tenant gets its own manual with its own hostnames and
its own name in the header. The pages are shared; only a handful of values differ per tenant.

Those values live in a single file, `docs/gebruikershandleiding/tenants/<tenant_id>.py`. This is the
only tenant file that does *not* live under `tenants/<tenant_id>/`, and it is **not optional**:
[conf.py](../gebruikershandleiding/conf.py) raises `RuntimeError` when the file for the tenant being
built is missing, and the release package holds the manual of every tenant in
[tenants/tenants.json](../../tenants/tenants.json) (`task bake:package` in
[package.yml](../../.github/workflows/package.yml) builds them with the `docs-html` bake targets). A
tenant added to `tenants.json` without this file breaks the release build.

How it is wired up:

- [conf.py](../gebruikershandleiding/conf.py) reads the `SPHINX_TENANT` environment variable
  (default `minvws`), loads `tenants/<tenant>.py` and merges it over the base config: `extlinks` and
  `html_theme_options` are merged key by key, so the tenant file only declares what it changes,
  while `myst_substitutions` is taken from the tenant file as a whole.
- [docker/sphinx/Dockerfile](../../docker/sphinx/Dockerfile) sets `SPHINX_TENANT` per build and
  runs it with `--fail-on-warning`. The tasks in [docs/Taskfile.docs.yml](../Taskfile.docs.yml)
  build it with the `docs-html` bake targets, the same build as the `docs-<tenant>` images.
- `docs:build` builds the `LOCAL_TENANTS` into `public/documentatie/<tenant>/`, and
  `docs:build:package` builds the `ALL_TENANTS` into `docs/_build/<tenant>/html/`, see
  [Local development](#local-development).

Three values differ per tenant:

| Value          | Meaning                                                            |
|----------------|--------------------------------------------------------------------|
| `_portal_name` | hostname of the public site, by convention `open.<tenant_id>.nl`   |
| `_balie_name`  | hostname of the admin, by convention `balie.<portal_name>`         |
| `logo_text`    | the full official name of the organisation, shown next to the logo |

Everything else is derived from those two hostnames: the `portal_*` and `balie_*` MyST substitutions
used in the manual, and the `:public:` and `:balie:` extlink roles. `minvws` is the exception to the
`_balie_name` convention: its admin lives on `balie.woo.irealisatie.nl` for historical reasons. New
tenants follow the convention.

The script below writes the file. Set `PORTAL_NAME` to the public hostname *without* a scheme and
`ORGANISATION` to the full official name:

```bash
#!/bin/sh

set -eu

TENANT_ID=${TENANT_ID:?TENANT_ID must be set}
PORTAL_NAME=${PORTAL_NAME:?PORTAL_NAME must be set}
ORGANISATION=${ORGANISATION:?ORGANISATION must be set}

TENANT_LOWER=$(printf '%s' "$TENANT_ID" | tr '[:upper:]' '[:lower:]')

TENANT_DIR="docs/gebruikershandleiding/tenants"
mkdir -p "$TENANT_DIR"

cat > "$TENANT_DIR/${TENANT_LOWER}.py" << EOF
_portal_name = "$PORTAL_NAME"
_balie_name = "balie.$PORTAL_NAME"

myst_substitutions = {
    "portal_name": f"{_portal_name}",
    "portal_url": f"https://{_portal_name}",
    "portal_link": f"[{_portal_name}](https://{_portal_name})",
    "balie_url": f"https://{_balie_name}/balie",
    "balie_link": f"[https://{_balie_name}/balie](https://{_balie_name}/balie)",
}

html_theme_options = {
    "logo_text": "$ORGANISATION",
}

extlinks = {
    "public": (f"{myst_substitutions['portal_url']}/%s", f"{_portal_name}/%s"),
    "balie": (f"{myst_substitutions['balie_url']}/%s", f"{_balie_name}/balie/%s"),
}
EOF
```

Build the manual for the new tenant to confirm the file is picked up:

```shell
task bake:docs-html TENANTS=minocw
```

This writes the HTML to `docs/_build/minocw/html/`, and works before the tenant is in
[tenants/tenants.json](../../tenants/tenants.json). Once it is, `task docs:build:package` builds it
together with the other tenants.

## Local development

A new tenant is not automatically part of the local development environment. Locally we deliberately
run only two tenants, `minvws` and `minfin`: that is enough to test multi-tenant behaviour, while
avoiding a duplicate set of workers and containers for every tenant we support.

This is controlled by two vars in [Taskfile.dist.yml](../../Taskfile.dist.yml):

- `ALL_TENANTS`: every tenant the application supports. It is read from
  [tenants/tenants.json](../../tenants/tenants.json), so a new tenant ends up here by being added to
  that file (see [Styling and assets](#styling-and-assets)).
- `LOCAL_TENANTS`: the subset that is actually configured and started locally. A new tenant is
  normally *not* added here.

Running a different or an additional tenant locally takes more than adding it to `LOCAL_TENANTS`.
The tenant also needs its own hosts, ports and environment variables, worker and container setup,
and client certificates. The following is part of what is involved, but the list is not necessarily
complete:

- [compose.yml](../../compose.yml), plus the variants in [docker/compose/](../../docker/compose/)
  such as `compose.two.yml`, `compose.orbstack.yml` and `.env.two`
- the per-tenant `<TENANT>_PUBLIC_HOST`, `<TENANT>_ADMIN_HOST` and `<TENANT>_PUBLICATION_API_HOST`
  variables and the `HTTP_HOST_TO_TENANT_MAPPING` in [.env.dev](../../.env.dev), and
  `<TENANT>_PUBLICATION_API_URL` in [Taskfile.dist.yml](../../Taskfile.dist.yml)
- the certificate enrollments in [docker/certs/enrollments/](../../docker/certs/enrollments/)
- the Robot Framework env files in
  [tests/robot_framework/envs/](../../tests/robot_framework/envs/)

## Requesting environments for a new tenant

The remote environments for a new tenant are not set up from this repository. We request them from
the operations team by creating a Zammad ticket (their ticketing system) for *each* environment:
acceptance and production. New tenants no longer get a test environment; only MINVWS has one. Check
the internal documentation about what needs to be provided in the request (issue).

The organisation supplies the technical details first. What we ask of them is described in the user manual, in
[Een eigen omgeving aanvragen](../gebruikershandleiding/aansluiten/eigen-omgeving.md). Once received, the ticket for
acceptance and production contains:

1. The names and domains: tenant full name, tenant short name, domain and the hostnames of the public website, the
   Balie and the Publication API.
2. The certificates for the domain of the public website and the Balie (production only; acceptance runs on an
   iRealisatie domain):
   1. ACME: directory URL, Key ID and HMAC key.
   2. DigiCert portal: user credentials.
3. Per Publication API consumer, the public key (`.pem`) of its PKIoverheid certificate (production only).

### After going to production

Registering the production website with the Rijksarchief (web archive) is a legal requirement. Once the tenant is live
on production, create an operations ticket to register its public website URL. The procedure is described in the
internal operations wiki (Woo multitenancy, section *Delivery*).
