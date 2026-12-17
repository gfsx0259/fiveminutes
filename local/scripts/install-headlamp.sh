#!/usr/bin/env bash
# Install Headlamp, the in-cluster Kubernetes UI, at https://kube.chase.io.
# Kubernetes Dashboard is archived. Headlamp is the replacement.
# People sign in with their own token. The Headlamp pod is not cluster-admin.
#
# On the machine, as root:
#   ./local/scripts/install-headlamp.sh
# From a laptop:
#   ssh root@HOST 'bash -s' < local/scripts/install-headlamp.sh
set -euo pipefail

if [[ "$(id -u)" -ne 0 ]]; then
  echo "Run as root on the target machine." >&2
  exit 1
fi

KUBECTL=(k3s kubectl)
if ! command -v k3s >/dev/null 2>&1; then
  KUBECTL=(kubectl)
fi

cert_dir=""
for candidate in /opt/rider/local/traefik/cert /opt/rider/traefik/cert; do
  if [[ -f "$candidate/_wildcard.chase.io.pem" ]]; then
    cert_dir=$candidate
    break
  fi
done
if [[ -z "$cert_dir" ]]; then
  echo "Wildcard cert for *.chase.io was not found on this machine." >&2
  exit 1
fi

"${KUBECTL[@]}" create namespace headlamp --dry-run=client -o yaml | "${KUBECTL[@]}" apply -f -
"${KUBECTL[@]}" -n headlamp create secret tls wildcard-chase \
  --cert="${cert_dir}/_wildcard.chase.io.pem" \
  --key="${cert_dir}/_wildcard.chase.io-key.pem" \
  --dry-run=client -o yaml | "${KUBECTL[@]}" apply -f -

values=$(mktemp)
trap 'rm -f "$values"' EXIT
cat >"$values" <<'EOF'
clusterRoleBinding:
  create: false
config:
  oidc:
    secret:
      create: false
ingress:
  enabled: true
  ingressClassName: traefik
  annotations:
    traefik.ingress.kubernetes.io/router.entrypoints: websecure
  hosts:
    - host: kube.chase.io
      paths:
        - path: /
          type: Prefix
    - host: kube.lead-mart.com
      paths:
        - path: /
          type: Prefix
  tls:
    - secretName: wildcard-chase
      hosts:
        - kube.chase.io
        - kube.lead-mart.com
EOF

export KUBECONFIG=/etc/rancher/k3s/k3s.yaml
docker run --rm --network host \
  -v /etc/rancher/k3s/k3s.yaml:/root/.kube/config:ro \
  -v "$values":/values.yaml:ro \
  -e KUBECONFIG=/root/.kube/config \
  alpine/helm:3.16.4 \
  upgrade --install headlamp headlamp \
  --repo https://kubernetes-sigs.github.io/headlamp/ \
  --namespace headlamp \
  --create-namespace \
  -f /values.yaml

"${KUBECTL[@]}" apply -f - <<'EOF'
apiVersion: traefik.io/v1alpha1
kind: Middleware
metadata:
  name: to-https
  namespace: headlamp
spec:
  redirectScheme:
    scheme: https
    permanent: true
---
apiVersion: traefik.io/v1alpha1
kind: IngressRoute
metadata:
  name: headlamp-http
  namespace: headlamp
spec:
  entryPoints: [web]
  routes:
    - match: Host(`kube.chase.io`) || Host(`kube.lead-mart.com`)
      kind: Rule
      middlewares:
        - name: to-https
      services:
        - name: headlamp
          port: 80
EOF

echo "UI: https://kube.chase.io"
echo "Sign in with a Kubernetes token. The Headlamp process itself has no cluster rights."
