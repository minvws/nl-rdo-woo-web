# Build from the repository root, so the contexts below resolve against it (bake doesn't use this file's directory):
#
#   docker buildx bake -f docker/docker-bake.hcl --print
#
# Only images. The targets that export files are in docker-bake.artifacts.hcl.
#
# The defaults are what a local build gets. `task bake:*` sets REVISION and SOURCE_DATE_EPOCH from git and PHP_IMAGE_TAG
# from .env, and CI sets the variables for a release. `task bake:php -- --no-cache` builds from scratch.

# Where the images are published, and where the PHP build cache lives.
variable "GHCR_REPO" {
  default = "ghcr.io/minvws/nl-rdo-woo-web"
}

# Where the built images are tagged. kube:build points it at the registry of the local k3d cluster.
variable "REPO" {
  default = GHCR_REPO
}

variable "VERSION" {
  default = "dev"
}

variable "REVISION" {
  default = ""
}

variable "SOURCE" {
  default = "https://github.com/minvws/nl-rdo-woo-web"
}

variable "LICENSES" {
  default = "EUPL-1.2"
}

# Comma-separated, so a subset can be built with SERVICES=public TENANTS=minvws. `task bake:*` sets TENANTS from
# tenants/tenants.json, because bake can't read a file.
variable "SERVICES" {
  default = "admin,public,publication_api,worker"
}

variable "TENANTS" {
  default = "minvws,minfin,minbuza,minocw,minienw"
}

# The commit time as a Unix timestamp. Bake also passes it to every target as the SOURCE_DATE_EPOCH build arg, which
# BuildKit uses for the timestamps in the image config.
variable "SOURCE_DATE_EPOCH" {
  default = ""
}

# The published PHP image tag whose build cache seeds the PHP targets. Empty skips the remote cache.
variable "PHP_IMAGE_TAG" {
  default = ""
}

# Per architecture, because CI builds every architecture on its own runner.
function "php_cache" {
  params = [tag, arch]
  result = "type=registry,ref=${lower(GHCR_REPO)}/php-cache:${tag}-${arch}"
}

function "image_tags" {
  params = [image]
  result = ["${lower(REPO)}/${image}:${VERSION}"]
}

# Empty values are left out rather than written as "".
function "image_labels" {
  params = [title, description]
  result = {
    for key, value in {
      "org.opencontainers.image.version"     = VERSION
      "org.opencontainers.image.revision"    = REVISION
      "org.opencontainers.image.source"      = SOURCE
      "org.opencontainers.image.url"         = SOURCE
      "org.opencontainers.image.created"     = _created()
      "org.opencontainers.image.licenses"    = LICENSES
      "org.opencontainers.image.title"       = title
      "org.opencontainers.image.description" = description
    } : key => value if value != ""
  }
}

function "image_annotations" {
  params = [title, description]
  result = [for key, value in image_labels(title, description) : "manifest:${key}=${value}"]
}

# Kubernetes resource names can't contain "_", so publication_api becomes publication-api.
function "image_name" {
  params = [service, tenant]
  result = "${replace(service, "_", "-")}-${tenant}"
}

# SOURCE_DATE_EPOCH as RFC 3339, so the created label is the commit time and not the time of the build.
function "_created" {
  params = []
  result = SOURCE_DATE_EPOCH == "" ? "" : timeadd("1970-01-01T00:00:00Z", "${SOURCE_DATE_EPOCH}s")
}

group "default" {
  targets = ["php", "utils", "robot", "clamav", "docs", "api-docs", "release"]
}

# What a production deployment runs, and what a release publishes.
group "production" {
  targets = ["docs", "api-docs", "release"]
}

# Provenance records the time of the build, so it would make every build differ. CI doesn't publish it either.
target "_common" {
  context = "."
  attest  = ["type=provenance,disabled=true"]
}

# app writes VERSION and REVISION into the image, so every target needs the same args to share one app build.
# GITHUB_TOKEN is optional and only lifts the GitHub rate limit for the vendor installs, e.g.
# GITHUB_TOKEN=$(gh auth token) task bake:app.
target "_php" {
  inherits   = ["_common"]
  dockerfile = "docker/php/Dockerfile"
  args = {
    VERSION  = VERSION
    REVISION = REVISION
  }
  secret     = ["id=github_token,env=GITHUB_TOKEN"]
  cache-from = PHP_IMAGE_TAG == "" ? [] : [php_cache(PHP_IMAGE_TAG, "amd64"), php_cache(PHP_IMAGE_TAG, "arm64")]
}

target "php" {
  inherits    = ["_php"]
  description = "The PHP image for local development"
  target      = "dev"
  tags        = image_tags("php")
  labels      = image_labels("Woo PHP", "PHP and Apache image for local development of the Woo platform")
  annotations = image_annotations("Woo PHP", "PHP and Apache image for local development of the Woo platform")
}

target "app" {
  inherits    = ["_php"]
  description = "The tenant- and service-agnostic production image"
  target      = "app"
  tags        = image_tags("app")
  labels      = image_labels("Woo app", "Tenant- and service-agnostic production image of the Woo platform")
  annotations = image_annotations("Woo app", "Tenant- and service-agnostic production image of the Woo platform")
}

# The matrix creates a group named release with one target per service and tenant, for example public-minfin.
target "release" {
  name        = image_name(service, tenant)
  inherits    = ["_php"]
  description = "The production image of ${service} for ${tenant}"
  matrix = {
    service = split(",", SERVICES)
    tenant  = split(",", TENANTS)
  }
  target = service == "worker" ? "worker-release" : "release"
  args = {
    APP_ID    = service
    TENANT_ID = tenant
  }
  tags        = image_tags(image_name(service, tenant))
  labels      = image_labels("Woo ${service} ${tenant}", "Production image of the Woo ${service} application for the ${tenant} tenant")
  annotations = image_annotations("Woo ${service} ${tenant}", "Production image of the Woo ${service} application for the ${tenant} tenant")
}

# The Sphinx sources come in as a named context, so docs/ stays out of the main context and the PHP layers.
target "docs" {
  name        = "docs-${tenant}"
  inherits    = ["_common"]
  description = "The user guide for ${tenant}"
  dockerfile  = "docker/sphinx/Dockerfile"
  matrix = {
    tenant = split(",", TENANTS)
  }
  target = "docs"
  args = {
    TENANT_ID = tenant
  }
  contexts = {
    docs-src = "./docs/gebruikershandleiding"
  }
  tags        = image_tags("docs-${tenant}")
  labels      = image_labels("Woo documentation ${tenant}", "User guide of the Woo platform for the ${tenant} tenant")
  annotations = image_annotations("Woo documentation ${tenant}", "User guide of the Woo platform for the ${tenant} tenant")
}

# The specs come from the release images of the same tenant, so SERVICES must include admin and publication_api.
target "api-docs" {
  name        = "api-docs-${tenant}"
  inherits    = ["_php"]
  description = "The API documentation for ${tenant}"
  matrix = {
    tenant = split(",", TENANTS)
  }
  target = "api-docs"
  args = {
    TENANT_ID = tenant
  }
  contexts = {
    publication-api-release = "target:${image_name("publication_api", tenant)}"
    admin-release           = "target:${image_name("admin", tenant)}"
  }
  tags        = image_tags("api-docs-${tenant}")
  labels      = image_labels("Woo API documentation ${tenant}", "Scalar page and OpenAPI specs of the Woo platform for the ${tenant} tenant")
  annotations = image_annotations("Woo API documentation ${tenant}", "Scalar page and OpenAPI specs of the Woo platform for the ${tenant} tenant")
}

target "utils" {
  inherits    = ["_common"]
  description = "A utils helper image"
  dockerfile  = "docker/utils/Dockerfile"
  tags        = image_tags("utils")
  labels      = image_labels("Woo utils", "Helper tools for the Woo platform")
  annotations = image_annotations("Woo utils", "Helper tools for the Woo platform")
}

# ClamAV with the Woo clamd.conf, for the local k3d cluster. Compose builds the same Dockerfile itself.
target "clamav" {
  inherits    = ["_common"]
  description = "ClamAV with the Woo configuration, for local clusters"
  dockerfile  = "docker/clamav/Dockerfile"
  tags        = image_tags("clamav")
  labels      = image_labels("Woo ClamAV", "ClamAV with the Woo configuration, for local clusters")
  annotations = image_annotations("Woo ClamAV", "ClamAV with the Woo configuration, for local clusters")
}

target "robot" {
  inherits    = ["_common"]
  description = "The Robot Framework image for the end-to-end tests"
  dockerfile  = "docker/robot/Dockerfile"
  tags        = image_tags("robot")
  labels      = image_labels("Woo Robot Framework", "Robot Framework Browser image for the Woo end-to-end tests")
  annotations = image_annotations("Woo Robot Framework", "Robot Framework Browser image for the Woo end-to-end tests")
}
