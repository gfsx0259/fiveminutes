<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class AddStockLotSales extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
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

    public function down(): void
    {
        $this->database()->execute('DROP TABLE IF EXISTS stock_lot_sales');
    }
}
