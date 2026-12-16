#!/usr/bin/env bash
# Patches the stage API env with vars required by the current code (idempotent).
set -euo pipefail

ENV="${RIDER_STAGE_API_ENV:-/opt/rider/apps/api/.env}"
[[ -f "$ENV" ]] || cp /opt/rider/apps/api/.env.example "$ENV"

append_if_missing() {
  local key="$1"
  local line="$2"
  if ! grep -q "^${key}=" "$ENV"; then
    printf '\n%s\n' "$line" >>"$ENV"
  fi
}

append_if_missing RIDER_KAFKA_MATCHER_TOPIC 'RIDER_KAFKA_MATCHER_TOPIC=rider.leads'
append_if_missing RIDER_KAFKA_MATCHER_GROUP 'RIDER_KAFKA_MATCHER_GROUP=rider-matcher'
append_if_missing RIDER_KAFKA_SETTLEMENT_TOPIC 'RIDER_KAFKA_SETTLEMENT_TOPIC=rider.lead.settlement'
append_if_missing RIDER_KAFKA_SETTLEMENT_GROUP 'RIDER_KAFKA_SETTLEMENT_GROUP=rider-balance'
append_if_missing RIDER_REDIS_HOST 'RIDER_REDIS_HOST=redis'
append_if_missing RIDER_REDIS_PORT 'RIDER_REDIS_PORT=6379'
append_if_missing RIDER_IMPERSONATION_SECRET 'RIDER_IMPERSONATION_SECRET=stage-impersonation-secret-change-me'
append_if_missing RIDER_MAILER_DSN 'RIDER_MAILER_DSN=smtp://mailpit:1025'
append_if_missing RIDER_MAIL_FROM 'RIDER_MAIL_FROM="Rider <no-reply@rider.io>"'

append_if_missing RIDER_KAFKA_BROKERS 'RIDER_KAFKA_BROKERS=kafka:29092'
append_if_missing RIDER_KAFKA_SECURITY_PROTOCOL 'RIDER_KAFKA_SECURITY_PROTOCOL=PLAINTEXT'
append_if_missing RIDER_KAFKA_SASL_MECHANISM 'RIDER_KAFKA_SASL_MECHANISM=PLAIN'
append_if_missing RIDER_KAFKA_SASL_USERNAME 'RIDER_KAFKA_SASL_USERNAME='
append_if_missing RIDER_KAFKA_SASL_PASSWORD 'RIDER_KAFKA_SASL_PASSWORD='
append_if_missing RIDER_KAFKA_EVENTS_TOPIC 'RIDER_KAFKA_EVENTS_TOPIC=rider.lead.events'
append_if_missing RIDER_KAFKA_POSTBACK_DISPATCH_GROUP 'RIDER_KAFKA_POSTBACK_DISPATCH_GROUP=rider-postback-dispatch'
append_if_missing RIDER_KAFKA_POSTBACK_TOPIC 'RIDER_KAFKA_POSTBACK_TOPIC=rider.postback'
append_if_missing RIDER_KAFKA_POSTBACK_GROUP 'RIDER_KAFKA_POSTBACK_GROUP=rider-postback'
append_if_missing RIDER_KAFKA_CRM_DISPATCH_GROUP 'RIDER_KAFKA_CRM_DISPATCH_GROUP=rider-crm-dispatch'
append_if_missing RIDER_KAFKA_CRM_TOPIC 'RIDER_KAFKA_CRM_TOPIC=rider.crm'
append_if_missing RIDER_KAFKA_CRM_GROUP 'RIDER_KAFKA_CRM_GROUP=rider-crm'
append_if_missing RIDER_CRM_PULL_EVERY 'RIDER_CRM_PULL_EVERY=600'

# The key that seals CRM secrets is generated once on the stage and stays there: a new key would make the sealed secrets unreadable.
if ! grep -q '^RIDER_CRM_KEY=' "$ENV"; then
  printf '\nRIDER_CRM_KEY=%s\n' "$(openssl rand -base64 32)" >>"$ENV"
fi

INFRA_ENV_SCRIPT="/opt/rider/local/scripts/infra-env.sh"
if [[ -x "$INFRA_ENV_SCRIPT" ]]; then
  "$INFRA_ENV_SCRIPT"
fi
