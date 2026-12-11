#!/usr/bin/env bash
set -euo pipefail

DIR="${RIDER_BACKUP_DIR:-/var/backups/rider}"
KEEP_DAYS="${RIDER_BACKUP_KEEP_DAYS:-14}"
APP_PG="${RIDER_APP_PG:-rider-infra-postgres-1}"
APP_DB="${RIDER_APP_DB:-app}"
KRATOS_PG="${RIDER_KRATOS_PG:-rider-id-rider-pg-1}"
KRATOS_DB="${RIDER_KRATOS_DB:-rider}"
PG_USER="${RIDER_PG_USER:-rider}"

stamp="$(date -u +%Y%m%dT%H%M%SZ)"

umask 077
mkdir -p "$DIR"

dump() {
  local container="$1" db="$2" name="$3"
  local part="$DIR/.$name-$stamp.part" final="$DIR/$name-$stamp.dump"

  docker exec "$container" pg_dump -U "$PG_USER" -Fc "$db" >"$part"
  docker exec -i "$container" pg_restore --list <"$part" >/dev/null
  mv "$part" "$final"
  echo "$(date -u +%FT%TZ) $final $(stat -c %s "$final") bytes"
}

cleanup() {
  find "$DIR" -maxdepth 1 -type f -name '.*.part' -delete
}
trap cleanup EXIT

dump "$APP_PG" "$APP_DB" rider-app
dump "$KRATOS_PG" "$KRATOS_DB" rider-kratos

find "$DIR" -maxdepth 1 -type f -name 'rider-*.dump' -mtime "+$KEEP_DAYS" -delete
