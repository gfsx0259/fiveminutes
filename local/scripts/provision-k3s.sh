#!/usr/bin/env bash
# Install a single-node k3s on a machine that already exists.
# Does not bind ports 80 and 443, so a compose Traefik on the same host keeps serving.
#
# On the machine, as root:
#   ./local/scripts/provision-k3s.sh
# From a laptop:
#   ssh root@HOST 'bash -s' < local/scripts/provision-k3s.sh
set -euo pipefail

if [[ "$(id -u)" -ne 0 ]]; then
  echo "Run as root on the target machine." >&2
  exit 1
fi

if systemctl is-active --quiet k3s 2>/dev/null; then
  echo "k3s is already running."
  k3s kubectl get nodes
  exit 0
fi

if ss -lnt | awk '{print $4}' | grep -qE '(:6443)$'; then
  echo "Port 6443 is already in use." >&2
  exit 1
fi

address="$(hostname -I | awk '{print $1}')"
curl -sfL https://get.k3s.io | sh -s - server \
  --disable=traefik \
  --write-kubeconfig-mode=600 \
  --tls-san="${address}"

k3s kubectl get nodes
echo "Kubeconfig: /etc/rancher/k3s/k3s.yaml"
echo "Traefik is not installed. Ports 80 and 443 are unchanged."
