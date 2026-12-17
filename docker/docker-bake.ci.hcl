# CI-only settings, merged on top of docker-bake.hcl:
#
#   ARCH=arm64 docker buildx bake -f docker/docker-bake.hcl -f docker/docker-bake.ci.hcl --print php
#
# Every architecture builds on its own runner and pushes by digest. The merge job of build-image.yml then tags the
# manifest list with the tag from docker-bake.hcl alone.

# The architecture of the runner, amd64 or arm64. Required: without it the platform is invalid and the build fails.
variable "ARCH" {
  default = ""
}

# Replaces image_tags from docker-bake.hcl, because BuildKit refuses to push a tagged name by digest.
function "image_tags" {
  params = [image]
  result = ["${lower(REPO)}/${image}"]
}

# rewrite-timestamp sets the time of every file to SOURCE_DATE_EPOCH, so the same commit gives the same digest.
target "_common" {
  platforms = ["linux/${ARCH}"]
  output    = ["type=image,push-by-digest=true,push=true,rewrite-timestamp=true"]
}

# _php in docker-bake.hcl seeds the build from the cache of PHP_IMAGE_TAG. This publishes the cache of the tag being
# built, so the next PHP_IMAGE_TAG bump starts warm.
target "php" {
  cache-to = ["${php_cache(VERSION, ARCH)},mode=max,image-manifest=true,oci-mediatypes=true,ignore-error=true"]
}

target "utils" {
  cache-from = [gha_cache("utils")]
  cache-to   = ["${gha_cache("utils")},mode=max"]
}

target "robot" {
  cache-from = [gha_cache("robot")]
  cache-to   = ["${gha_cache("robot")},mode=max"]
}

function "gha_cache" {
  params = [scope]
  result = "type=gha,scope=${scope}-${ARCH}"
}
