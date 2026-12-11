#!/usr/bin/env bash
set -euo pipefail

PG="${RIDER_KRATOS_PG:-rider-id-rider-pg-1}"

docker exec -i "$PG" psql -U rider -d rider -v ON_ERROR_STOP=1 -q <<'SQL'
DO $$
BEGIN
  IF to_regclass('public.identity_verifiable_addresses') IS NULL THEN
    RAISE NOTICE 'Kratos tables are not there yet, nothing to verify';
    RETURN;
  END IF;

  INSERT INTO identity_verifiable_addresses (id, status, via, verified, value, verified_at, identity_id, created_at, updated_at, nid)
  SELECT gen_random_uuid(), 'completed', 'email', true, lower(i.traits->>'email'), now(), i.id, now(), now(), i.nid
  FROM identities i
  WHERE i.traits->>'email' IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM identity_verifiable_addresses a WHERE a.identity_id = i.id);
END
$$;
SQL

echo "Identities that had no verified address are marked verified."
