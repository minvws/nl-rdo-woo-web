#!/usr/bin/env bash
# Lints the Helm charts and validates the manifests they render against the Kubernetes version of the local cluster.
# Needs no cluster. Usage: lint-charts.sh <tenant>...
set -euo pipefail

cd "$(dirname "$0")/.."

if [ $# -eq 0 ]; then
    echo "Usage: $0 <tenant>..." >&2
    exit 1
fi

# docker.io/rancher/k3s:v1.36.4-k3s1 gives 1.36.0, so the schemas match the cluster's minor version.
k8s_version="$(yq '.image' k3d-woo.yml | sed -E 's/.*:v([0-9]+\.[0-9]+)\..*/\1.0/')"
cache="$HOME/.cache/kubeconform"
mkdir -p "$cache"

validate() {
    kubeconform -strict -summary -kubernetes-version "$k8s_version" -cache "$cache" \
        -schema-location default \
        -schema-location 'https://raw.githubusercontent.com/datreeio/CRDs-catalog/main/{{.Group}}/{{.ResourceKind}}_{{.ResourceAPIVersion}}.json'
}

echo "--- woo-local-deps"
helm lint --strict charts/woo-local-deps
helm template woo-deps charts/woo-local-deps --namespace woo-deps | validate

for tenant in "$@"; do
    echo "--- woo, tenant $tenant"
    helm lint --strict charts/woo -f values/k3d.yaml --set tenant="$tenant"
    helm template "woo-$tenant" charts/woo --namespace "woo-$tenant" -f values/k3d.yaml --set tenant="$tenant" | validate
done
