#!/usr/bin/env bash
# Install a single-node k3s on a machine that already exists.
# Traefik comes with the cluster and binds 80 and 443.
# Free those ports first. On the Rider stand that is the compose proxy:
#   docker stop rider-edge-traefik-1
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

ports_busy() {
  ss -lnt | awk '{print $4}' | grep -qE '(:80|:443)$'
}

enable_bundled_traefik() {
  local unit=/etc/systemd/system/k3s.service
  if ! grep -q -- "--disable=traefik" "$unit"; then
    return 0
  fi
  if ports_busy; then
    echo "Ports 80 and 443 are still in use. Free them, then run this again." >&2
    ss -lptn | awk 'NR==1 || /:80 |:443 /' >&2
    exit 1
  fi
  sed -i "/--disable=traefik/d" "$unit"
  systemctl daemon-reload
  systemctl restart k3s
}

if systemctl is-active --quiet k3s 2>/dev/null; then
  enable_bundled_traefik
  echo "k3s is already running."
  k3s kubectl get nodes
  exit 0
fi

if ss -lnt | awk '{print $4}' | grep -qE '(:6443)$'; then
  echo "Port 6443 is already in use." >&2
  exit 1
fi

if ports_busy; then
  echo "Ports 80 and 443 are in use. The bundled Traefik needs them." >&2
  ss -lptn | awk 'NR==1 || /:80 |:443 /' >&2
  exit 1
fi

address="$(hostname -I | awk '{print $1}')"
curl -sfL https://get.k3s.io | sh -s - server \
  --write-kubeconfig-mode=600 \
  --tls-san="${address}"

k3s kubectl get nodes
echo "Kubeconfig: /etc/rancher/k3s/k3s.yaml"
echo "Traefik is included and will bind 80 and 443."
