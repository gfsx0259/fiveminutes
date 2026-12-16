#!/usr/bin/env bash
set -euo pipefail

ENV="${RIDER_INFRA_ENV:-$(cd "$(dirname "$0")/.." && pwd)/infra/.env}"

if [[ -f "$ENV" ]] && grep -q '^RIDER_KAFKA_UI_USERS=' "$ENV"; then
  exit 0
fi

user="admin"
password="$(openssl rand -base64 24 | tr -d '/+=' | cut -c1-24)"
hash="$(openssl passwd -apr1 "$password")"

umask 077
{
  printf 'RIDER_KAFKA_UI_USER=%s\n' "$user"
  printf 'RIDER_KAFKA_UI_PASSWORD=%s\n' "$password"
  printf "RIDER_KAFKA_UI_USERS='%s:%s'\n" "$user" "$hash"
} >>"$ENV"

echo "Kafka UI login written to $ENV"
