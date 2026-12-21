#!/usr/bin/env bash
# Build and deploy to a local kind cluster. Never touches other contexts.
set -euo pipefail
cd "$(dirname "$0")/.."

cluster=portfolio
kube=(kubectl --context "kind-$cluster")

if ! kind get clusters 2>/dev/null | grep -qx "$cluster"; then
  kind create cluster --name "$cluster" --wait 120s
fi

DOCKER_BUILDKIT=1 docker build --target app -t quotedesk:local .
kind load docker-image quotedesk:local --name "$cluster"

"${kube[@]}" apply -f k8s/namespace.yaml
kube+=(-n quotedesk)

has_secret() { [[ -n "$("${kube[@]}" get secret "$1" --ignore-not-found -o name)" ]]; }
has_secret quotedesk || "${kube[@]}" create secret generic quotedesk \
  --from-literal=app-key="base64:$(openssl rand -base64 32)"
has_secret quotedesk-db || "${kube[@]}" create secret generic quotedesk-db \
  --from-literal=POSTGRES_DB=quotedesk \
  --from-literal=POSTGRES_USER=quotedesk \
  --from-literal=POSTGRES_PASSWORD="$(openssl rand -hex 24)"

"${kube[@]}" apply -f k8s/postgres.yaml
"${kube[@]}" rollout status statefulset/postgres --timeout=180s

"${kube[@]}" delete job quotedesk-migrate --ignore-not-found
"${kube[@]}" apply -f k8s/migrate-job.yaml
if ! "${kube[@]}" wait --for=condition=complete job/quotedesk-migrate --timeout=120s; then
  "${kube[@]}" logs job/quotedesk-migrate || true
  exit 1
fi

"${kube[@]}" apply -k k8s
# The tag does not change between builds, so restart to pick up the new image.
"${kube[@]}" rollout restart deployment/quotedesk
"${kube[@]}" rollout status deployment/quotedesk --timeout=120s

echo "Open it with:"
echo "  kubectl --context kind-$cluster -n quotedesk port-forward service/quotedesk 8082:80"
