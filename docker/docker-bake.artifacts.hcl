# Targets that export files to the local filesystem instead of building images. Merged on top of docker-bake.hcl, whose
# variables, functions and targets it reuses, so always load both:
#
#   docker buildx bake -f docker/docker-bake.hcl -f docker/docker-bake.artifacts.hcl --print docs-html
#
# Never merge docker-bake.ci.hcl as well: its _common pushes images by digest for one architecture.
#
# The local exporter doesn't remove files that a previous export left behind, so `task bake:*` empties the destination
# first.

# Every destination is relative to it, so a whole set of artifacts can be written somewhere else. Outside the working
# directory bake asks for --allow=fs.write=<dir>.
variable "ARTIFACTS_DIR" {
  default = "."
}

# Where docs-html writes the HTML. %s becomes the tenant; without it every tenant writes to the same directory.
variable "DOCS_HTML_DEST" {
  default = "docs/_build/%s/html"
}

# Where openapi writes the specs and the Scalar page. %s becomes the tenant, as in DOCS_HTML_DEST.
variable "OPENAPI_DEST" {
  default = "var/openapi/%s"
}

function "artifact_output" {
  params = [path]
  result = ["type=local,dest=${ARTIFACTS_DIR}/${path}"]
}

# The HTML of the docs images without the web server, for the docs:build tasks and local inspection.
target "docs-html" {
  name        = "docs-html-${tenant}"
  inherits    = ["docs-${tenant}"]
  description = "The HTML of the user guide for ${tenant}"
  matrix = {
    tenant = split(",", TENANTS)
  }
  target = "docs-files"
  tags   = []
  output = artifact_output(replace(DOCS_HTML_DEST, "%s", tenant))
}

# The files of the api-docs images without the web server, for Spectral and local inspection.
target "openapi" {
  name        = "openapi-${tenant}"
  inherits    = ["api-docs-${tenant}"]
  description = "The OpenAPI specs and Scalar page for ${tenant}"
  matrix = {
    tenant = split(",", TENANTS)
  }
  target = "api-docs-files"
  tags   = []
  output = artifact_output(replace(OPENAPI_DEST, "%s", tenant))
}

target "vendor" {
  inherits    = ["_php"]
  description = "The Composer dependencies without the dev packages, as in the app image"
  target      = "vendor-files"
  output      = artifact_output("vendor")
}

target "vendor-dev" {
  inherits    = ["_php"]
  description = "The Composer dependencies with the dev packages, for local development"
  target      = "vendor-dev-files"
  output      = artifact_output("vendor")
}

target "node-modules" {
  inherits    = ["_php"]
  description = "The pnpm dependencies"
  target      = "node-modules-files"
  output      = artifact_output("node_modules")
}

# public/build and the Scalar page in public/api, the output of `pnpm run build`.
target "assets" {
  inherits    = ["_php"]
  description = "The front-end assets"
  target      = "assets-files"
  output      = artifact_output("public")
}

target "version" {
  inherits    = ["_php"]
  description = "public/version.json with VERSION and REVISION"
  target      = "version-files"
  output      = artifact_output("public")
}

# assets:install installs the same files for every tenant, so the admin release image of the first one is enough.
target "bundles" {
  inherits    = ["_php"]
  description = "The bundle assets that assets:install installs into public/bundles"
  target      = "bundles-files"
  contexts = {
    admin-release = "target:${image_name("admin", split(",", TENANTS)[0])}"
  }
  output = artifact_output("public/bundles")
}

variable "G4_TRIAL_VERSION" {
  default = "v2.4"
}

target "_certs" {
  inherits   = ["_common"]
  dockerfile = "docker/certs/Dockerfile"
  args = {
    G4_TRIAL_VERSION = G4_TRIAL_VERSION
  }
}

# The local mTLS PKI that the publication_api service mounts.
target "certs" {
  inherits    = ["_certs"]
  description = "The local mTLS PKI"
  target      = "certs-files"
  output      = artifact_output("docker/certs/generated")
}

target "certs-dev" {
  inherits    = ["_certs"]
  description = "The local mTLS client certificates"
  target      = "certs-dev-files"
  output      = artifact_output("certs/dev")
}
