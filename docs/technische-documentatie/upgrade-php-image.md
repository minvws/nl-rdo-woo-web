# Guide: Upgrading the PHP Docker Image

This guide describes step-by-step how to safely and correctly upgrade the PHP Docker image in this project, including updating dependencies and testing the new version. Follow these instructions carefully to ensure compatibility and stability.

---

## 1. Introduction

This procedure is intended for upgrading the PHP version used in the Docker environment of this platform. This is required for bug fixes, security updates, or framework version bumps.

**Note:** Always test thoroughly after an upgrade, and commit changes in a separate branch!

---

## 2. Preparation

- Check which PHP version you want to upgrade to.
- Create a new feature branch:

```bash
git checkout -b upgrade/php-image-<version>
```

---

## 3. Adjust the Dockerfile

- Open: `docker/php/Dockerfile`
- Change the `FROM php:...` line. It pins a full tag, of the shape:

```Dockerfile
FROM php:<major>.<minor>.<patch>-apache-<debian-codename>
```

Adjust this to the desired version/tag. **Be sure to include the full tag, including the patch version.** See the
[official PHP image tags](https://hub.docker.com/_/php/tags) for what is available.

> This guide deliberately does not name concrete versions — they go stale. Check `docker/php/Dockerfile`,
> `PHP_IMAGE_TAG` in `.env` and `composer.json` for what is actually pinned right now.

---

## 4. Build the Image & Resolve Conflicts

- Build the new PHP image:

```bash
task bake:php
```

- Resolve any build errors/conflicts immediately in the Dockerfile or dependency lists.

The build reuses the build cache of the published image that `PHP_IMAGE_TAG` in `.env` points to, so only the steps you
changed are rebuilt. To build from scratch instead:

```bash
task bake:php -- --no-cache
```

---

## 5. Set PHP_IMAGE_TAG

- Set a unique tag for the new image (for example `dev`, or the new image version) as an environment variable:

```bash
export PHP_IMAGE_TAG=dev
```

> `task bake:php` tags the image as `ghcr.io/minvws/nl-rdo-woo-web-private/php:dev`, or with another tag through `VERSION` (`VERSION=0.29.0 task bake:php`).
> The exported `PHP_IMAGE_TAG` overrides the one in `.env`, so compose uses your image without changing any file.

---

## 6. Reset Containers

- Rebuild and reset all containers so they use the new image:

```bash
task reset
```

---

## 7. Check PHP Version

- Start a shell in the PHP container:

```bash
task shell
```

- Check the PHP version:

```bash
php -v
```

**Output should match the desired version, e.g.**

```bash
PHP <version> (cli) (built: ...)
...
Zend Engine <version> ...
```

---

## 8. Update .env

- Set `PHP_IMAGE_TAG` in `.env` to the new image version. Both `compose.yml` (for the `public`, `admin`,
  `publication_api`, `worker_minvws` and `worker_minfin` services) and `task bake:*` (for the build cache) read it:

```dotenv
PHP_IMAGE_TAG=<image-version>
```

---

## 9. Bump & Update composer.json

- Set the correct PHP version constraint in `composer.json`, if the minimum has changed. It is a caret constraint on the
  `php` key:

```json
"php": "^<major>.<minor>"
```

- Run an update (note the `-W` for dependency tree!):

```bash
composer update -W
```

- Resolve any dependency errors/conflicts immediately.

---

## 10. Run Rector for Code Style and Language Features

Run Rector to automatically update your codebase to use new code styles and language features available in the new PHP version. This helps ensure
compatibility and leverages improvements in the language. From inside the container (`task shell`):

```bash
composer rector-preview   # dry run, shows what would change
composer rector           # apply the changes
```

`rector.php` calls `->withPhpSets()` without arguments, which means Rector takes the target PHP version from the `php`
constraint in `composer.json`. So do step 9 before this step, otherwise Rector will still be working against the old
version.

Then re-run the static analysis and code style checks, since a PHP bump often surfaces new findings:

```bash
composer checktype    # PHPStan
composer checkstyle   # phpcs + php-cs-fixer, --dry-run
```

---

## 11. Commit and Push

Commit all relevant files in the branch:

- Dockerfile
- .env
- composer.json + composer.lock

---

## 12. PR & Trigger Build

- Create a Pull Request.
- Trigger the `Build PHP image` workflow ([.github/workflows/build-php-image.yml](../../.github/workflows/build-php-image.yml))
  with the correct version, so the new tag exists in ghcr.io before anything tries to pull it. The workflow starts from
  the build cache of the current `PHP_IMAGE_TAG` and publishes the cache of the new version as
  `php-cache:<version>-<arch>`. Tick `no-cache` to build from scratch.
- Check that tests pass in CI.
