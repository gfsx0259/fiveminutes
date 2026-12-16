CREATE TABLE IF NOT EXISTS crm_deliveries
(
    id UUID,
    attempt UInt8,
    connection_id UUID,
    organization_id UUID,
    lead_uuid Nullable(UUID),
    kind LowCardinality(String),
    is_test UInt8,
    status LowCardinality(String),
    method LowCardinality(String),
    url String,
    headers String,
    body String,
    response_code Nullable(UInt16),
    response_body String,
    error String,
    external_id String,
    autologin String,
    duration_ms UInt32,
    next_attempt_at Nullable(DateTime64(3, 'UTC')),
    created_at DateTime64(3, 'UTC')
)
ENGINE = MergeTree
PARTITION BY toYYYYMM(created_at)
ORDER BY (connection_id, created_at, id, attempt)
TTL toDateTime(created_at) + INTERVAL 60 DAY
SETTINGS index_granularity = 8192
