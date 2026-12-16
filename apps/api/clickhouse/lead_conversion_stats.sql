-- Daily conversion rollups for affiliates (buyer) and partners (seller).
-- Rebuilt from leads FINAL so ReplacingMergeTree status updates stay correct.
CREATE TABLE IF NOT EXISTS lead_conversion_stats
(
    organization_id UUID,
    party_role LowCardinality(String),
    party_id UUID,
    vertical LowCardinality(String),
    country LowCardinality(String),
    traffic_source LowCardinality(String),
    day Date,
    sold UInt64,
    approved UInt64,
    rejected UInt64,
    waiting UInt64,
    rebuilt_at DateTime64(6, 'UTC')
)
ENGINE = ReplacingMergeTree(rebuilt_at)
PARTITION BY toYYYYMM(day)
ORDER BY (organization_id, party_role, party_id, vertical, country, traffic_source, day)
SETTINGS index_granularity = 8192;
