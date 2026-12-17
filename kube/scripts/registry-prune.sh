#!/usr/bin/env bash
# Deletes the tags in the registry of the local cluster that aren't the last kube:build and that nothing in the cluster
# refers to, then frees their space. Also removes the node's copies of this registry's images that no container uses.
# Runs on the host and only needs Docker.
# Usage: registry-prune.sh <registry>/<path> [--yes], e.g. woo-registry.localhost:5050/minvws/nl-rdo-woo-web-private
set -euo pipefail

registry="${1%%/*}"
container="${registry%:*}"
server="k3d-${K3D_CLUSTER_NAME:-woo-cluster}-server-0"
last_build="$(cat "$(dirname "$0")/../.image-tag" 2>/dev/null || true)"
repositories=/var/lib/registry/docker/registry/v2/repositories
accept=application/vnd.oci.image.index.v1+json,application/vnd.oci.image.manifest.v1+json
accept+=,application/vnd.docker.distribution.manifest.list.v2+json,application/vnd.docker.distribution.manifest.v2+json

if [ -z "$(docker ps -q --filter "name=^${container}$")" ]; then
    echo "The registry $container isn't running. Start the cluster with task kube:up" >&2
    exit 1
fi

# <repository>:<tag> per line.
all="$(docker exec "$container" find "$repositories" -type d -path '*/_manifests/tags/*' -prune \
    | sed -e "s#^$repositories/##" -e 's#/_manifests/tags/#:#' | sort)"
# A Deployment keeps its old ReplicaSets at 0 replicas for a rollback; only the ones with replicas count.
in_use="$( {
    docker exec "$server" kubectl get pods,deployments,statefulsets,daemonsets,jobs,cronjobs --all-namespaces \
        -o jsonpath='{..image}'
    echo
    docker exec "$server" kubectl get replicasets --all-namespaces -o jsonpath='{.items[?(@.spec.replicas>0)]..image}'
} | tr ' ' '\n' | sed -n "s#^$registry/##p" | sort -u)"

keep=()
delete=()
for image in $all; do
    if [ "${image##*:}" = "$last_build" ] || grep -qxF "$image" <<<"$in_use"; then
        keep+=("$image")
    else
        delete+=("$image")
    fi
done

confirm() {
    [ "${2:-}" = --yes ] && return 0
    read -r -p "$1 [y/N] " answer
    [[ "$answer" =~ ^[yY] ]] || { echo "Nothing deleted."; exit 0; }
}

# Removes the node's copies of images from this registry that no container uses. crictl rmi --prune would also remove
# the images of k3s that no container uses, like the pause image every new pod needs.
prune_node() {
    local used unused
    used="$(docker exec "$server" crictl ps --all --output json | grep -o 'sha256:[0-9a-f]\{64\}' | sort -u)"
    unused="$(docker exec "$server" crictl images --no-trunc \
        | awk -v prefix="$registry/" 'index($1, prefix) == 1 { print $1 ":" $2, $3 }' \
        | while read -r image id; do grep -qxF "$id" <<<"$used" || echo "$image"; done)"
    if [ -z "$unused" ]; then
        echo "Nothing to remove from the node."
        return
    fi
    echo "Removed from the node:"
    for image in $unused; do
        docker exec "$server" crictl rmi "$image" >/dev/null
        echo "  $image"
    done
}

if [ ${#delete[@]} -eq 0 ]; then
    echo "Nothing to delete from the registry: every tag is the last kube:build${last_build:+ ($last_build)} or in use."
    confirm "Remove the node's copies of this registry's images that no container uses?" "${2:-}"
    prune_node
    exit 0
fi

# garbage-collect --delete-untagged in registry 2.8 deletes the per-platform manifests of a multi-platform image, because
# only the index is tagged. Every image kube:build pushes is a single manifest, so stop if that ever changes.
for image in "${keep[@]}"; do
    if curl -fsS -H "Accept: $accept" "http://$registry/v2/${image%:*}/manifests/${image##*:}" | grep -q '"manifests"'; then
        echo "$image is a multi-platform image, which the garbage collection of this registry would break. Nothing deleted." >&2
        exit 1
    fi
done

echo "Keeps (the last kube:build${last_build:+, $last_build}, or in use by the cluster):"
printf '  %s\n' "${keep[@]:-(none)}"
echo "Deletes:"
printf '  %s\n' "${delete[@]}"

confirm "Delete ${#delete[@]} tags, and the node's copies that no container uses?" "${2:-}"

before="$(docker exec "$container" du -sh /var/lib/registry | cut -f1)"
for image in "${delete[@]}"; do
    docker exec "$container" rm -rf "$repositories/${image%:*}/_manifests/tags/${image##*:}"
done
# Deletes every manifest without a tag, then every layer no manifest needs.
if ! output="$(docker exec "$container" registry garbage-collect --delete-untagged /etc/docker/registry/config.yml 2>&1)"; then
    echo "$output" >&2
    exit 1
fi
# The registry caches which layers exist. Without a restart, a push could skip a layer that was just deleted.
docker restart "$container" >/dev/null
until curl -fsS -o /dev/null "http://$registry/v2/"; do sleep 1; done
echo "Deleted ${#delete[@]} tags. The registry went from $before to $(docker exec "$container" du -sh /var/lib/registry | cut -f1)."
prune_node
