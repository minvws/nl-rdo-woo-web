#!/usr/bin/env bash
# Puts the Secret woo-<tenant>-secrets (APP_SECRET, DATABASE_ENCRYPTION_KEY) in namespace woo-<tenant>. The original is
# kept in woo-deps next to the database it encrypts, so kube:woo:down and up keep the key, and kube:deps:down removes
# both. It's only created when it's missing: a new key makes the encrypted data unreadable.
# Runs in the kube compose service. Usage: woo-secret.sh <tenant> <admin image>
set -euo pipefail

tenant="$1"
image="$2"
namespace="woo-$tenant"
secret="woo-$tenant-secrets"

if ! kubectl get namespace woo-deps >/dev/null 2>&1; then
    echo "Namespace woo-deps doesn't exist. Install the backing services first with task kube:deps:up" >&2
    exit 1
fi

if ! kubectl get secret "$secret" --namespace woo-deps >/dev/null 2>&1; then
    # 32 characters: the session handler uses APP_SECRET as a Halite key, which must be 32 bytes.
    app_secret="$(head -c 16 /dev/urandom | od -An -tx1 | tr -d ' \n')"
    # The key is in Halite's export format, so the application has to make it. The image is only in the cluster's
    # registry, so it runs in a pod. The first pull of the image can take longer than the default minute.
    key="$(kubectl run "woo-$tenant-database-key" --namespace woo-deps --image "$image" --restart Never \
        --pod-running-timeout 10m --rm --stdin --quiet --command -- bin/console generate:database-key \
        | sed -n 's/^Key: //p')"
    if [ -z "$key" ]; then
        echo "bin/console generate:database-key in $image gave no key." >&2
        exit 1
    fi
    kubectl create secret generic "$secret" --namespace woo-deps \
        --from-literal APP_SECRET="$app_secret" \
        --from-literal DATABASE_ENCRYPTION_KEY="$key" >/dev/null
    echo "Secret $secret created in woo-deps."
fi

kubectl create namespace "$namespace" --dry-run=client --output yaml | kubectl apply --filename - >/dev/null
kubectl get secret "$secret" --namespace woo-deps --output json \
    | jq --arg namespace "$namespace" '{apiVersion, kind, type, data, metadata: {name: .metadata.name, namespace: $namespace}}' \
    | kubectl apply --filename - >/dev/null
echo "Secret $secret is in $namespace."
