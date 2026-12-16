#!/bin/sh
set -eu
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname tracking -c "ALTER SCHEMA public OWNER TO tracking;"
psql -v ON_ERROR_STOP=1 --username tracking --dbname tracking -f /tracking/schema.sql
