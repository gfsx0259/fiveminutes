<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class StockHiddenLots extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        $this->database()->execute("
            CREATE TABLE stock_hidden_lots (
                id UUID PRIMARY KEY,
                organization_id UUID NOT NULL REFERENCES organizations (id) ON DELETE CASCADE,
                buyer_id UUID NOT NULL REFERENCES users (id) ON DELETE CASCADE,
                country VARCHAR(2) NOT NULL,
                vertical VARCHAR(64) NOT NULL,
                payment_model VARCHAR(16) NOT NULL,
                updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )
        ");
        $this->database()->execute('
            CREATE UNIQUE INDEX stock_hidden_lots_lot_idx
            ON stock_hidden_lots (organization_id, buyer_id, country, vertical, payment_model)
        ');
        $this->database()->execute('
            CREATE INDEX stock_hidden_lots_lookup_idx
            ON stock_hidden_lots (organization_id, country, vertical, payment_model)
        ');
        // Grain changed (traffic → payment_model); old off-sale rows cannot be mapped safely.
        $this->database()->execute('DROP TABLE IF EXISTS stock_lot_sales');
    }

    public function down(): void
    {
        $this->database()->execute('DROP TABLE IF EXISTS stock_hidden_lots');
        $this->database()->execute("
            CREATE TABLE stock_lot_sales (
                id UUID PRIMARY KEY,
                organization_id UUID NOT NULL REFERENCES organizations (id) ON DELETE CASCADE,
                buyer_id UUID NOT NULL REFERENCES users (id) ON DELETE CASCADE,
                country VARCHAR(2) NOT NULL,
                vertical VARCHAR(64) NOT NULL,
                traffic_source VARCHAR(32) NOT NULL,
                on_sale BOOLEAN NOT NULL DEFAULT TRUE,
                updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )
        ");
        $this->database()->execute('
            CREATE UNIQUE INDEX stock_lot_sales_lot_idx
            ON stock_lot_sales (organization_id, buyer_id, country, vertical, traffic_source)
        ');
        $this->database()->execute('
            CREATE INDEX stock_lot_sales_off_sale_idx
            ON stock_lot_sales (organization_id, country, vertical, traffic_source)
            WHERE on_sale = FALSE
        ');
    }
}
