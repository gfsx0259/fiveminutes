#!/usr/bin/env bash
# Install Argo CD into a running k3s and publish https://argo.chase.io.
# TLS is the existing mkcert wildcard *.chase.io. The key stays on the
# machine; this script only creates a cluster Secret from it.
# Traefik terminates TLS. Argo CD serves plain HTTP behind it.
#
# On the machine, as root, from a checkout that has deploy/argocd/ingress.yaml:
#   ./local/scripts/install-argocd.sh
# From a laptop (ingress is embedded, certs must already be on the host):
#   ssh root@HOST 'bash -s' < local/scripts/install-argocd.sh
set -euo pipefail

if [[ "$(id -u)" -ne 0 ]]; then
  echo "Run as root on the target machine." >&2
  exit 1
fi

KUBECTL=(k3s kubectl)
if ! command -v k3s >/dev/null 2>&1; then
  KUBECTL=(kubectl)
fi

cert=""
for candidate in \
  /opt/rider/local/traefik/cert/_wildcard.chase.io.pem \
  /opt/rider/traefik/cert/_wildcard.chase.io.pem
do
  if [[ -f "$candidate" ]]; then
    cert=$candidate
    break
  fi
done
if [[ -z "$cert" ]]; then
  echo "Wildcard cert for *.chase.io was not found on this machine." >&2
  exit 1
fi
key="${cert%.pem}-key.pem"
if [[ ! -f "$key" ]]; then
  echo "Missing key next to $cert" >&2
  exit 1
fi

"${KUBECTL[@]}" create namespace argocd --dry-run=client -o yaml | "${KUBECTL[@]}" apply -f -
# Server-side apply: the ApplicationSet CRD is larger than the last-applied annotation limit.
"${KUBECTL[@]}" apply --server-side --force-conflicts -n argocd -f https://raw.githubusercontent.com/argoproj/argo-cd/stable/manifests/install.yaml

"${KUBECTL[@]}" -n argocd create secret tls chase-wildcard \
  --cert="$cert" --key="$key" \
  --dry-run=client -o yaml | "${KUBECTL[@]}" apply -f -

"${KUBECTL[@]}" -n argocd patch configmap argocd-cmd-params-cm --type merge \
  -p '{"data":{"server.insecure":"true"}}'

script_path=${BASH_SOURCE[0]:-}
ingress=""
if [[ -n "$script_path" && -f "$script_path" ]]; then
  root=$(cd "$(dirname "$script_path")/../.." && pwd)
  if [[ -f "$root/deploy/argocd/ingress.yaml" ]]; then
    ingress=$root/deploy/argocd/ingress.yaml
  fi
fi
if [[ -n "$ingress" ]]; then
  "${KUBECTL[@]}" apply -f "$ingress"
else
  "${KUBECTL[@]}" apply -f - <<'EOF'
apiVersion: networking.k8s.io/v1
kind: Ingress
metadata:
  name: argocd-server
  namespace: argocd
spec:
  ingressClassName: traefik
  tls:
    - hosts:
        - argo.chase.io
      secretName: chase-wildcard
  rules:
    - host: argo.chase.io
      http:
        paths:
          - path: /
            pathType: Prefix
            backend:
              service:
                name: argocd-server
                port:
                  name: http
EOF
fi

"${KUBECTL[@]}" -n argocd rollout restart deployment/argocd-server
"${KUBECTL[@]}" -n argocd rollout status deployment/argocd-server --timeout=300s
"${KUBECTL[@]}" -n argocd get deploy,ingress
echo "UI: https://argo.chase.io"
echo "User: admin"
echo -n "Password: "
"${KUBECTL[@]}" -n argocd get secret argocd-initial-admin-secret -o jsonpath='{.data.password}' | base64 -d
echo
