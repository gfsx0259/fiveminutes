CREATE TABLE IF NOT EXISTS leads (
    id BIGSERIAL PRIMARY KEY,
    external_id VARCHAR(255) NOT NULL UNIQUE,
    payload JSONB NOT NULL DEFAULT '{}'::jsonb,
    headers JSONB NOT NULL DEFAULT '{}'::jsonb,
    adapter_slug VARCHAR(64),
    request_path TEXT,
    status VARCHAR(50) NOT NULL DEFAULT 'new',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

ALTER TABLE leads ADD COLUMN IF NOT EXISTS headers JSONB NOT NULL DEFAULT '{}'::jsonb;
ALTER TABLE leads ADD COLUMN IF NOT EXISTS adapter_slug VARCHAR(64);
ALTER TABLE leads ADD COLUMN IF NOT EXISTS request_path TEXT;
ALTER TABLE leads ADD COLUMN IF NOT EXISTS rejection JSONB;
ALTER TABLE leads ADD COLUMN IF NOT EXISTS deposited BOOLEAN NOT NULL DEFAULT FALSE;

CREATE INDEX IF NOT EXISTS leads_created_at_idx ON leads (created_at DESC);
CREATE INDEX IF NOT EXISTS leads_adapter_slug_idx ON leads (adapter_slug);

CREATE TABLE IF NOT EXISTS adapter_contracts (
    slug VARCHAR(64) PRIMARY KEY,
    required_headers JSONB NOT NULL DEFAULT '[]'::jsonb,
    required_fields JSONB NOT NULL DEFAULT '[]'::jsonb,
    ingest_path VARCHAR(255),
    status_path VARCHAR(255),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

ALTER TABLE adapter_contracts ADD COLUMN IF NOT EXISTS ingest_path VARCHAR(255);
ALTER TABLE adapter_contracts ADD COLUMN IF NOT EXISTS status_path VARCHAR(255);
ALTER TABLE adapter_contracts ADD COLUMN IF NOT EXISTS status_template JSONB;
ALTER TABLE adapter_contracts ADD COLUMN IF NOT EXISTS status_values JSONB NOT NULL DEFAULT '[]'::jsonb;
ALTER TABLE adapter_contracts ADD COLUMN IF NOT EXISTS ingest_template JSONB;
ALTER TABLE adapter_contracts ADD COLUMN IF NOT EXISTS ingest_reject_template JSONB;
ALTER TABLE adapter_contracts ADD COLUMN IF NOT EXISTS deposit_path VARCHAR(255);
ALTER TABLE adapter_contracts ADD COLUMN IF NOT EXISTS deposit_template JSONB;

DROP INDEX IF EXISTS adapter_contracts_ingest_path_uidx;
CREATE UNIQUE INDEX IF NOT EXISTS adapter_contracts_ingest_path_uidx
    ON adapter_contracts ((split_part(ingest_path, '?', 1)))
    WHERE ingest_path IS NOT NULL AND ingest_path <> '';

DROP INDEX IF EXISTS adapter_contracts_status_path_uidx;
CREATE UNIQUE INDEX IF NOT EXISTS adapter_contracts_status_path_uidx
    ON adapter_contracts ((split_part(status_path, '?', 1)))
    WHERE status_path IS NOT NULL AND status_path <> '';

DROP INDEX IF EXISTS adapter_contracts_deposit_path_uidx;
CREATE UNIQUE INDEX IF NOT EXISTS adapter_contracts_deposit_path_uidx
    ON adapter_contracts ((split_part(deposit_path, '?', 1)))
    WHERE deposit_path IS NOT NULL AND deposit_path <> ''
      AND split_part(deposit_path, '?', 1) IS DISTINCT FROM split_part(status_path, '?', 1);

INSERT INTO adapter_contracts (slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template)
VALUES (
    'enlopy',
    '[]'::jsonb,
    '["link_id","fname","email","fullphone","ip","country","language"]'::jsonb,
    '/api/v3/integration?api_token=any',
    '/api/v3/get-leads?api_token=any',
    '{
        "success": true,
        "data": [
            {
                "id": "{{lead.id}}",
                "link_id": "{{lead.link_id}}",
                "registration_date": "{{lead.created_at}}",
                "status": "{{lead.status}}",
                "acq": "{{lead.acq}}"
            }
        ]
    }'::jsonb,
    '["new","approved","unavailable","not_interested","invalid_data"]'::jsonb,
    '{"success": true, "id": "{{lead.id}}", "autologin": "{{lead.login_url}}"}'::jsonb,
    '{"success": false, "message": "rejected by dummy"}'::jsonb
)
ON CONFLICT (slug) DO UPDATE SET
    required_headers = COALESCE(NULLIF(adapter_contracts.required_headers, '[]'::jsonb), EXCLUDED.required_headers),
    required_fields = COALESCE(NULLIF(adapter_contracts.required_fields, '[]'::jsonb), EXCLUDED.required_fields),
    ingest_path = COALESCE(adapter_contracts.ingest_path, EXCLUDED.ingest_path),
    status_path = COALESCE(adapter_contracts.status_path, EXCLUDED.status_path),
    status_template = COALESCE(adapter_contracts.status_template, EXCLUDED.status_template),
    status_values = COALESCE(NULLIF(adapter_contracts.status_values, '[]'::jsonb), EXCLUDED.status_values),
    ingest_template = COALESCE(adapter_contracts.ingest_template, EXCLUDED.ingest_template),
    ingest_reject_template = COALESCE(adapter_contracts.ingest_reject_template, EXCLUDED.ingest_reject_template),
    updated_at = NOW();

INSERT INTO adapter_contracts (slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template)
VALUES (
    'trackbox',
    '["x-trackbox-username","x-trackbox-password","x-api-key"]'::jsonb,
    '["ai","gi","ci","firstname","lastname","email","phone","userip"]'::jsonb,
    '/api/signup/procform',
    '/api/pull/customers',
    '{
        "status": true,
        "metadata": { "timezone": "UTC" },
        "message": "Data Pulled Successfully",
        "data": [
            {
                "customerData": {
                    "uniqueid": "{{lead.uniqueid}}",
                    "customer_id": "{{lead.customer_id}}",
                    "call_status": "{{lead.status}}",
                    "created": "{{lead.created}}",
                    "updated": "{{lead.updated}}",
                    "id": "{{lead.id}}",
                    "countrcode": "{{lead.country}}",
                    "ip": "{{lead.ip}}",
                    "brand_status": 1,
                    "regtime": "{{lead.regtime}}",
                    "ai": "{{lead.ai}}",
                    "ci": "{{lead.ci}}",
                    "depositor": "{{lead.depositor}}",
                    "firstname": "{{lead.firstname}}",
                    "lastname": "{{lead.lastname}}"
                },
                "tracking": {
                    "MPC_1": "{{lead.MPC_1}}",
                    "so": "{{lead.so}}",
                    "lg": "{{lead.lg}}",
                    "country": "{{lead.country}}",
                    "ip": "{{lead.ip}}"
                },
                "brandResponse": ""
            }
        ]
    }'::jsonb,
    '["new","Call Back","No Answer","No Interest","Wrong Info"]'::jsonb,
    '{"status": true, "addonData": {"data": {"customerId": "{{lead.external_id}}"}}, "data": "{{lead.login_url}}"}'::jsonb,
    '{"status": false, "errorMessage": "rejected by dummy"}'::jsonb
)
ON CONFLICT (slug) DO UPDATE SET
    required_headers = COALESCE(NULLIF(adapter_contracts.required_headers, '[]'::jsonb), EXCLUDED.required_headers),
    required_fields = COALESCE(NULLIF(adapter_contracts.required_fields, '[]'::jsonb), EXCLUDED.required_fields),
    ingest_path = COALESCE(adapter_contracts.ingest_path, EXCLUDED.ingest_path),
    status_path = COALESCE(adapter_contracts.status_path, EXCLUDED.status_path),
    status_template = COALESCE(adapter_contracts.status_template, EXCLUDED.status_template),
    status_values = COALESCE(NULLIF(adapter_contracts.status_values, '[]'::jsonb), EXCLUDED.status_values),
    ingest_template = COALESCE(adapter_contracts.ingest_template, EXCLUDED.ingest_template),
    ingest_reject_template = COALESCE(adapter_contracts.ingest_reject_template, EXCLUDED.ingest_reject_template),
    updated_at = NOW();

INSERT INTO adapter_contracts (slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template)
VALUES (
    'irev',
    '["Authorization"]'::jsonb,
    '["first_name","email","phone","ip"]'::jsonb,
    '/api/affiliates/v2/leads',
    NULL,
    NULL,
    '[]'::jsonb,
    '{"lead_uuid":"{{lead.external_id}}","auto_login_url":"{{lead.login_url}}"}'::jsonb,
    NULL
)
ON CONFLICT (slug) DO UPDATE SET
    required_headers = COALESCE(NULLIF(adapter_contracts.required_headers, '[]'::jsonb), EXCLUDED.required_headers),
    required_fields = COALESCE(NULLIF(adapter_contracts.required_fields, '[]'::jsonb), EXCLUDED.required_fields),
    ingest_path = COALESCE(adapter_contracts.ingest_path, EXCLUDED.ingest_path),
    status_path = COALESCE(adapter_contracts.status_path, EXCLUDED.status_path),
    status_template = COALESCE(adapter_contracts.status_template, EXCLUDED.status_template),
    status_values = COALESCE(NULLIF(adapter_contracts.status_values, '[]'::jsonb), EXCLUDED.status_values),
    ingest_template = COALESCE(adapter_contracts.ingest_template, EXCLUDED.ingest_template),
    ingest_reject_template = COALESCE(adapter_contracts.ingest_reject_template, EXCLUDED.ingest_reject_template),
    updated_at = NOW();

INSERT INTO adapter_contracts (slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template)
VALUES (
    'affapi',
    '[]'::jsonb,
    '["email","first_name","phone","_ip"]'::jsonb,
    '/leads',
    NULL,
    NULL,
    '[]'::jsonb,
    '{"lead":{"id":"{{lead.id}}"},"extras":{"custom_field_1":"{{lead.login_url}}"}}'::jsonb,
    NULL
)
ON CONFLICT (slug) DO UPDATE SET
    required_headers = COALESCE(NULLIF(adapter_contracts.required_headers, '[]'::jsonb), EXCLUDED.required_headers),
    required_fields = COALESCE(NULLIF(adapter_contracts.required_fields, '[]'::jsonb), EXCLUDED.required_fields),
    ingest_path = COALESCE(adapter_contracts.ingest_path, EXCLUDED.ingest_path),
    status_path = COALESCE(adapter_contracts.status_path, EXCLUDED.status_path),
    status_template = COALESCE(adapter_contracts.status_template, EXCLUDED.status_template),
    status_values = COALESCE(NULLIF(adapter_contracts.status_values, '[]'::jsonb), EXCLUDED.status_values),
    ingest_template = COALESCE(adapter_contracts.ingest_template, EXCLUDED.ingest_template),
    ingest_reject_template = COALESCE(adapter_contracts.ingest_reject_template, EXCLUDED.ingest_reject_template),
    updated_at = NOW();

INSERT INTO adapter_contracts (slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template)
VALUES (
    'pmm',
    '["Api-Key"]'::jsonb,
    '["email","firstName","phone","ip"]'::jsonb,
    '/api/v2/leads',
    NULL,
    NULL,
    '[]'::jsonb,
    '{"details":{"customerID":"{{lead.id}}","redirect":{"url":"{{lead.login_url}}"}}}'::jsonb,
    NULL
)
ON CONFLICT (slug) DO UPDATE SET
    required_headers = COALESCE(NULLIF(adapter_contracts.required_headers, '[]'::jsonb), EXCLUDED.required_headers),
    required_fields = COALESCE(NULLIF(adapter_contracts.required_fields, '[]'::jsonb), EXCLUDED.required_fields),
    ingest_path = COALESCE(adapter_contracts.ingest_path, EXCLUDED.ingest_path),
    status_path = COALESCE(adapter_contracts.status_path, EXCLUDED.status_path),
    status_template = COALESCE(adapter_contracts.status_template, EXCLUDED.status_template),
    status_values = COALESCE(NULLIF(adapter_contracts.status_values, '[]'::jsonb), EXCLUDED.status_values),
    ingest_template = COALESCE(adapter_contracts.ingest_template, EXCLUDED.ingest_template),
    ingest_reject_template = COALESCE(adapter_contracts.ingest_reject_template, EXCLUDED.ingest_reject_template),
    updated_at = NOW();

INSERT INTO adapter_contracts (slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template)
VALUES (
    'hn-crm',
    '["X-Api-Key"]'::jsonb,
    '["profile.email","ip"]'::jsonb,
    '/api/external/integration/lead',
    NULL,
    NULL,
    '[]'::jsonb,
    '{"success":true,"leadId":"{{lead.id}}","redirectUrl":"{{lead.login_url}}"}'::jsonb,
    '{"success":false,"message":"rejected by dummy"}'::jsonb
)
ON CONFLICT (slug) DO UPDATE SET
    required_headers = COALESCE(NULLIF(adapter_contracts.required_headers, '[]'::jsonb), EXCLUDED.required_headers),
    required_fields = COALESCE(NULLIF(adapter_contracts.required_fields, '[]'::jsonb), EXCLUDED.required_fields),
    ingest_path = COALESCE(adapter_contracts.ingest_path, EXCLUDED.ingest_path),
    status_path = COALESCE(adapter_contracts.status_path, EXCLUDED.status_path),
    status_template = COALESCE(adapter_contracts.status_template, EXCLUDED.status_template),
    status_values = COALESCE(NULLIF(adapter_contracts.status_values, '[]'::jsonb), EXCLUDED.status_values),
    ingest_template = COALESCE(adapter_contracts.ingest_template, EXCLUDED.ingest_template),
    ingest_reject_template = COALESCE(adapter_contracts.ingest_reject_template, EXCLUDED.ingest_reject_template),
    updated_at = NOW();

INSERT INTO adapter_contracts (slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template)
VALUES (
    'repost',
    '[]'::jsonb,
    '["ApiKey","Email","FirstName","PhoneNumber"]'::jsonb,
    '/repost.php?act=register',
    NULL,
    NULL,
    '[]'::jsonb,
    '{"ret_valid":true,"leadid":"{{lead.id}}","url":"{{lead.login_url}}"}'::jsonb,
    '{"ret_valid":false,"ret_message":"rejected by dummy"}'::jsonb
)
ON CONFLICT (slug) DO UPDATE SET
    required_headers = COALESCE(NULLIF(adapter_contracts.required_headers, '[]'::jsonb), EXCLUDED.required_headers),
    required_fields = COALESCE(NULLIF(adapter_contracts.required_fields, '[]'::jsonb), EXCLUDED.required_fields),
    ingest_path = COALESCE(adapter_contracts.ingest_path, EXCLUDED.ingest_path),
    status_path = COALESCE(adapter_contracts.status_path, EXCLUDED.status_path),
    status_template = COALESCE(adapter_contracts.status_template, EXCLUDED.status_template),
    status_values = COALESCE(NULLIF(adapter_contracts.status_values, '[]'::jsonb), EXCLUDED.status_values),
    ingest_template = COALESCE(adapter_contracts.ingest_template, EXCLUDED.ingest_template),
    ingest_reject_template = COALESCE(adapter_contracts.ingest_reject_template, EXCLUDED.ingest_reject_template),
    updated_at = NOW();

INSERT INTO adapter_contracts (slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template)
VALUES (
    'monstrack',
    '["Authorization"]'::jsonb,
    '["firstName","email","phone","ipAddress"]'::jsonb,
    '/api/system/v1/leads',
    NULL,
    NULL,
    '[]'::jsonb,
    '{"leadId":"{{lead.id}}","redirectUrl":"{{lead.login_url}}"}'::jsonb,
    NULL
)
ON CONFLICT (slug) DO UPDATE SET
    required_headers = COALESCE(NULLIF(adapter_contracts.required_headers, '[]'::jsonb), EXCLUDED.required_headers),
    required_fields = COALESCE(NULLIF(adapter_contracts.required_fields, '[]'::jsonb), EXCLUDED.required_fields),
    ingest_path = COALESCE(adapter_contracts.ingest_path, EXCLUDED.ingest_path),
    status_path = COALESCE(adapter_contracts.status_path, EXCLUDED.status_path),
    status_template = COALESCE(adapter_contracts.status_template, EXCLUDED.status_template),
    status_values = COALESCE(NULLIF(adapter_contracts.status_values, '[]'::jsonb), EXCLUDED.status_values),
    ingest_template = COALESCE(adapter_contracts.ingest_template, EXCLUDED.ingest_template),
    ingest_reject_template = COALESCE(adapter_contracts.ingest_reject_template, EXCLUDED.ingest_reject_template),
    updated_at = NOW();

INSERT INTO adapter_contracts (slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template)
VALUES (
    'tulguard',
    '["x-api-key"]'::jsonb,
    '["first_name","email","phone","ip"]'::jsonb,
    '/lead/register',
    NULL,
    NULL,
    '[]'::jsonb,
    '{"status":true,"data":{"id":"{{lead.id}}","autologinUrl":"{{lead.login_url}}"}}'::jsonb,
    '{"status":false,"message":"rejected by dummy"}'::jsonb
)
ON CONFLICT (slug) DO UPDATE SET
    required_headers = COALESCE(NULLIF(adapter_contracts.required_headers, '[]'::jsonb), EXCLUDED.required_headers),
    required_fields = COALESCE(NULLIF(adapter_contracts.required_fields, '[]'::jsonb), EXCLUDED.required_fields),
    ingest_path = COALESCE(adapter_contracts.ingest_path, EXCLUDED.ingest_path),
    status_path = COALESCE(adapter_contracts.status_path, EXCLUDED.status_path),
    status_template = COALESCE(adapter_contracts.status_template, EXCLUDED.status_template),
    status_values = COALESCE(NULLIF(adapter_contracts.status_values, '[]'::jsonb), EXCLUDED.status_values),
    ingest_template = COALESCE(adapter_contracts.ingest_template, EXCLUDED.ingest_template),
    ingest_reject_template = COALESCE(adapter_contracts.ingest_reject_template, EXCLUDED.ingest_reject_template),
    updated_at = NOW();

INSERT INTO adapter_contracts (slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template)
VALUES (
    'bestcliq',
    '[]'::jsonb,
    '["api_key","first_name","email","phone"]'::jsonb,
    '/api/v1/AddLead',
    NULL,
    NULL,
    '[]'::jsonb,
    '{"result":"success","values":{"id":"{{lead.id}}"},"autologin_link":"{{lead.login_url}}"}'::jsonb,
    '{"result":"fail","description":"rejected by dummy"}'::jsonb
)
ON CONFLICT (slug) DO UPDATE SET
    required_headers = COALESCE(NULLIF(adapter_contracts.required_headers, '[]'::jsonb), EXCLUDED.required_headers),
    required_fields = COALESCE(NULLIF(adapter_contracts.required_fields, '[]'::jsonb), EXCLUDED.required_fields),
    ingest_path = COALESCE(adapter_contracts.ingest_path, EXCLUDED.ingest_path),
    status_path = COALESCE(adapter_contracts.status_path, EXCLUDED.status_path),
    status_template = COALESCE(adapter_contracts.status_template, EXCLUDED.status_template),
    status_values = COALESCE(NULLIF(adapter_contracts.status_values, '[]'::jsonb), EXCLUDED.status_values),
    ingest_template = COALESCE(adapter_contracts.ingest_template, EXCLUDED.ingest_template),
    ingest_reject_template = COALESCE(adapter_contracts.ingest_reject_template, EXCLUDED.ingest_reject_template),
    updated_at = NOW();

INSERT INTO adapter_contracts (slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template)
VALUES (
    'midas',
    '["Authorization"]'::jsonb,
    '["name","email","phone","ip"]'::jsonb,
    '/customer/lead',
    NULL,
    NULL,
    '[]'::jsonb,
    '{"status":"success","uuid":"{{lead.external_id}}","autologinLink":"{{lead.login_url}}"}'::jsonb,
    '{"status":"fail","message":"rejected by dummy"}'::jsonb
)
ON CONFLICT (slug) DO UPDATE SET
    required_headers = COALESCE(NULLIF(adapter_contracts.required_headers, '[]'::jsonb), EXCLUDED.required_headers),
    required_fields = COALESCE(NULLIF(adapter_contracts.required_fields, '[]'::jsonb), EXCLUDED.required_fields),
    ingest_path = COALESCE(adapter_contracts.ingest_path, EXCLUDED.ingest_path),
    status_path = COALESCE(adapter_contracts.status_path, EXCLUDED.status_path),
    status_template = COALESCE(adapter_contracts.status_template, EXCLUDED.status_template),
    status_values = COALESCE(NULLIF(adapter_contracts.status_values, '[]'::jsonb), EXCLUDED.status_values),
    ingest_template = COALESCE(adapter_contracts.ingest_template, EXCLUDED.ingest_template),
    ingest_reject_template = COALESCE(adapter_contracts.ingest_reject_template, EXCLUDED.ingest_reject_template),
    updated_at = NOW();

INSERT INTO adapter_contracts (slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template)
VALUES (
    'crownex',
    '["Authorization"]'::jsonb,
    '["leads"]'::jsonb,
    '/affiliates/leads',
    NULL,
    NULL,
    '[]'::jsonb,
    '{"data":{"validCnt":1,"valid":[{"id":"{{lead.id}}","login_url":"{{lead.login_url}}"}]}}'::jsonb,
    '{"data":{"validCnt":0,"valid":[]},"message":"rejected by dummy"}'::jsonb
)
ON CONFLICT (slug) DO UPDATE SET
    required_headers = COALESCE(NULLIF(adapter_contracts.required_headers, '[]'::jsonb), EXCLUDED.required_headers),
    required_fields = COALESCE(NULLIF(adapter_contracts.required_fields, '[]'::jsonb), EXCLUDED.required_fields),
    ingest_path = COALESCE(adapter_contracts.ingest_path, EXCLUDED.ingest_path),
    status_path = COALESCE(adapter_contracts.status_path, EXCLUDED.status_path),
    status_template = COALESCE(adapter_contracts.status_template, EXCLUDED.status_template),
    status_values = COALESCE(NULLIF(adapter_contracts.status_values, '[]'::jsonb), EXCLUDED.status_values),
    ingest_template = COALESCE(adapter_contracts.ingest_template, EXCLUDED.ingest_template),
    ingest_reject_template = COALESCE(adapter_contracts.ingest_reject_template, EXCLUDED.ingest_reject_template),
    updated_at = NOW();

INSERT INTO adapter_contracts (slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template)
VALUES (
    'connectify',
    '["Authorization"]'::jsonb,
    '["full_name","email","phone","ip"]'::jsonb,
    '/api/leads',
    NULL,
    NULL,
    '[]'::jsonb,
    '{"status":true,"lead_id":"{{lead.id}}"}'::jsonb,
    '{"status":false,"message":"rejected by dummy"}'::jsonb
)
ON CONFLICT (slug) DO UPDATE SET
    required_headers = COALESCE(NULLIF(adapter_contracts.required_headers, '[]'::jsonb), EXCLUDED.required_headers),
    required_fields = COALESCE(NULLIF(adapter_contracts.required_fields, '[]'::jsonb), EXCLUDED.required_fields),
    ingest_path = COALESCE(adapter_contracts.ingest_path, EXCLUDED.ingest_path),
    status_path = COALESCE(adapter_contracts.status_path, EXCLUDED.status_path),
    status_template = COALESCE(adapter_contracts.status_template, EXCLUDED.status_template),
    status_values = COALESCE(NULLIF(adapter_contracts.status_values, '[]'::jsonb), EXCLUDED.status_values),
    ingest_template = COALESCE(adapter_contracts.ingest_template, EXCLUDED.ingest_template),
    ingest_reject_template = COALESCE(adapter_contracts.ingest_reject_template, EXCLUDED.ingest_reject_template),
    updated_at = NOW();

INSERT INTO adapter_contracts (slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template)
VALUES (
    'plustf',
    '["Authorization"]'::jsonb,
    '["firstName","email","phone","ip"]'::jsonb,
    '/api/register-lead',
    NULL,
    NULL,
    '[]'::jsonb,
    '{"leadId":"{{lead.id}}","autologin":"{{lead.login_url}}"}'::jsonb,
    NULL
)
ON CONFLICT (slug) DO UPDATE SET
    required_headers = COALESCE(NULLIF(adapter_contracts.required_headers, '[]'::jsonb), EXCLUDED.required_headers),
    required_fields = COALESCE(NULLIF(adapter_contracts.required_fields, '[]'::jsonb), EXCLUDED.required_fields),
    ingest_path = COALESCE(adapter_contracts.ingest_path, EXCLUDED.ingest_path),
    status_path = COALESCE(adapter_contracts.status_path, EXCLUDED.status_path),
    status_template = COALESCE(adapter_contracts.status_template, EXCLUDED.status_template),
    status_values = COALESCE(NULLIF(adapter_contracts.status_values, '[]'::jsonb), EXCLUDED.status_values),
    ingest_template = COALESCE(adapter_contracts.ingest_template, EXCLUDED.ingest_template),
    ingest_reject_template = COALESCE(adapter_contracts.ingest_reject_template, EXCLUDED.ingest_reject_template),
    updated_at = NOW();

UPDATE adapter_contracts SET
    status_template = jsonb_set(
        COALESCE(status_template, '{}'::jsonb),
        '{data,0,acq}',
        '"{{lead.acq}}"'
    ),
    updated_at = NOW()
WHERE slug = 'enlopy'
  AND status_template#>'{data,0,acq}' IS NULL;

UPDATE adapter_contracts SET
    deposit_path = COALESCE(NULLIF(deposit_path, ''), '/api/pull/customers?type=4'),
    deposit_template = COALESCE(
        deposit_template,
        jsonb_set(
            COALESCE(status_template, '{}'::jsonb),
            '{data,0,customerData,depositor}',
            '"{{lead.depositor}}"'
        )
    ),
    updated_at = NOW()
WHERE slug = 'trackbox';
