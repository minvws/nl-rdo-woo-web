#!/usr/bin/env bash
# Prints the images in the registry of the local cluster as a table, one row per tag and platform.
# Runs in the kube compose service. Usage: registry-images.sh <registry>/<path>, e.g.
# woo-registry.localhost:5050/minvws/nl-rdo-woo-web-private
set -euo pipefail

registry="${1%%/*}"
prefix="${1#*/}/"
last_build="$(cat "$(dirname "$0")/../.image-tag" 2>/dev/null || true)"

# curl resolves *.localhost to the loopback itself, so it has to be told where the registry container is.
ip="$(getent hosts "${registry%:*}" | awk '{ print $1 }')"
if [ -z "$ip" ]; then
    echo "The registry ${registry%:*} isn't running. Start the cluster with task kube:up" >&2
    exit 1
fi

accept=application/vnd.oci.image.index.v1+json,application/vnd.oci.image.manifest.v1+json
accept+=,application/vnd.docker.distribution.manifest.list.v2+json,application/vnd.docker.distribution.manifest.v2+json

# Usage: api <path> [curl option]...
api() {
    local path="$1"
    shift
    curl -fsS --resolve "$registry:$ip" -H "Accept: $accept" "$@" "http://$registry/v2/$path"
}

# Prints "<os>/<arch> <manifest digest> <compressed size in bytes>" for every platform of an image.
platforms() {
    local digest manifest
    digest="$(api "$1/manifests/$2" --head | awk 'tolower($1) == "docker-content-digest:" { print $2 }' | tr -d '\r')"
    manifest="$(api "$1/manifests/$digest")"
    if jq -e '.manifests' <<<"$manifest" >/dev/null; then
        # Attestations are in the index too, as platform unknown/unknown.
        for digest in $(jq -r '.manifests[] | select(.platform.os != "unknown") | .digest' <<<"$manifest"); do
            platforms "$1" "$digest"
        done
    else
        echo "$(api "$1/blobs/$(jq -r '.config.digest' <<<"$manifest")" | jq -r '"\(.os)/\(.architecture)"')" \
            "$digest" "$(jq '[.layers[].size] | add' <<<"$manifest")"
    fi
}

rows() {
    for repo in $(api _catalog | jq -r '.repositories[]'); do
        for tag in $(api "$repo/tags/list" | jq -r '.tags // [] | .[]'); do
            platforms "$repo" "$tag" | while read -r platform digest size; do
                digest="${digest#sha256:}"
                echo "${repo#"$prefix"},$tag$([ "$tag" = "$last_build" ] && echo '*' || true),${digest:0:12},$platform,$(((size + 524288) / 1048576)) MiB"
            done
        done
    done
}

table="$(rows)"
if [ -z "$table" ]; then
    echo "The registry is empty. Build and push the images with task kube:build"
    exit 0
fi

echo "Registry: $1"
# gum has no alignment per column, so the sizes and their header are padded to align right.
width="$(cut -d, -f5 <<<"$table" | awk '{ if (length > w) w = length } END { print (w > 4 ? w : 4) }')"
table="$(awk -F, -v OFS=, -v w="$width" '{ $5 = sprintf("%" w "s", $5) } 1' <<<"$table")"
# gum keeps the first row bold as its selected row, even with --print. TERM=dumb drops all styling.
TERM=dumb gum table --print --columns "Image,Tag,Digest,Platform,$(printf '%*s' "$width" Size)" <<<"$table"
if [ -n "$last_build" ]; then
    echo "* The last kube:build, in kube/.image-tag."
fi
