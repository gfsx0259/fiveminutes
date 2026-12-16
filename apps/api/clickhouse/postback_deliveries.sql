CREATE TABLE IF NOT EXISTS postback_deliveries
(
    id UUID,
    attempt UInt8,
    postback_id UUID,
    organization_id UUID,
    lead_uuid Nullable(UUID),
    event LowCardinality(String),
    is_test UInt8,
    status LowCardinality(String),
    method LowCardinality(String),
    url String,
    headers String,
    body String,
    response_code Nullable(UInt16),
    response_body String,
    error String,
    duration_ms UInt32,
    next_attempt_at Nullable(DateTime64(3, 'UTC')),
    created_at DateTime64(3, 'UTC')
)
ENGINE = MergeTree
PARTITION BY toYYYYMM(created_at)
ORDER BY (postback_id, created_at, id, attempt)
TTL toDateTime(created_at) + INTERVAL 30 DAY
SETTINGS index_granularity = 8192
