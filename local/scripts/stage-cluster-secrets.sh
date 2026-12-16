#!/usr/bin/env bash
# Cluster secrets for the stand. Run on the machine, as root.
# Reads the compose env and the mkcert wildcards that already live there.
# Nothing from this script is written back to git.
#
#   ssh root@HOST 'bash -s' < local/scripts/stage-cluster-secrets.sh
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
  echo "Wildcard certs were not found on this machine." >&2
  exit 1
fi

env_file=""
for candidate in /opt/rider/apps/api/.env /opt/rider/api/.env; do
  if [[ -f "$candidate" ]]; then
    env_file=$candidate
    break
  fi
done
if [[ -z "$env_file" ]]; then
  echo "API env file was not found on this machine." >&2
  exit 1
fi

"${KUBECTL[@]}" create namespace rider --dry-run=client -o yaml | "${KUBECTL[@]}" apply -f -

for apex in chase marshall rider e2e; do
  "${KUBECTL[@]}" -n kube-system create secret tls "wildcard-${apex}" \
    --cert="${cert_dir}/_wildcard.${apex}.io.pem" \
    --key="${cert_dir}/_wildcard.${apex}.io-key.pem" \
    --dry-run=client -o yaml | "${KUBECTL[@]}" apply -f -
done

"${KUBECTL[@]}" apply -f - <<'EOF'
apiVersion: traefik.io/v1alpha1
kind: TLSStore
metadata:
  name: default
  namespace: kube-system
spec:
  defaultCertificate:
    secretName: wildcard-chase
  certificates:
    - secretName: wildcard-chase
    - secretName: wildcard-marshall
    - secretName: wildcard-rider
    - secretName: wildcard-e2e
EOF

tmp=$(mktemp)
trap 'rm -f "$tmp"' EXIT
python3 - "$env_file" "$tmp" <<'PY'
import sys
src, dst = sys.argv[1], sys.argv[2]
lines = []
for raw in open(src):
    line = raw.strip()
    if not line or line.startswith("#") or "=" not in line:
        continue
    key, value = line.split("=", 1)
    if len(value) >= 2 and value[0] == value[-1] == '"':
        value = value[1:-1]
    if value == "":
        continue
    lines.append(f"{key}={value}")
open(dst, "w").write("\n".join(lines) + "\n")
PY

pg_user=$(docker exec rider-id-rider-pg-1 printenv POSTGRES_USER)
pg_pass=$(docker exec rider-id-rider-pg-1 printenv POSTGRES_PASSWORD)
pg_db=$(docker exec rider-id-rider-pg-1 printenv POSTGRES_DB)
python3 - "$tmp" "$pg_user" "$pg_pass" "$pg_db" <<'PY'
import sys
path, user, password, db = sys.argv[1:]
dsn = f"postgres://{user}:{password}@10.42.0.1:5434/{db}?sslmode=disable&max_conns=20&max_idle_conns=4"
with open(path, "a") as fh:
    fh.write(f"KRATOS_DSN={dsn}\n")
PY
unset pg_user pg_pass pg_db

"${KUBECTL[@]}" -n rider create secret generic rider-env \
  --from-env-file="$tmp" \
  --dry-run=client -o yaml | "${KUBECTL[@]}" apply -f -

if [[ ! -f /root/.ssh/github_fiveminutes ]]; then
  echo "Deploy key /root/.ssh/github_fiveminutes is missing; Argo CD cannot read the repo." >&2
  exit 1
fi
"${KUBECTL[@]}" -n argocd create secret generic repo-fiveminutes \
  --from-literal=type=git \
  --from-literal=url=git@github.com:gfsx0259/fiveminutes.git \
  --from-file=sshPrivateKey=/root/.ssh/github_fiveminutes \
  --dry-run=client -o yaml | "${KUBECTL[@]}" apply -f -
"${KUBECTL[@]}" -n argocd label secret repo-fiveminutes argocd.argoproj.io/secret-type=repository --overwrite
echo "Secrets are in the cluster."
