<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class AddTeamAssets extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        $this->database()->execute("
            CREATE TABLE team_assets (
                asset_id UUID PRIMARY KEY,
                kind VARCHAR(16) NOT NULL,
                account_id UUID NOT NULL REFERENCES users (id) ON DELETE CASCADE,
                unit_id UUID REFERENCES team_units (id),
                opened_by VARCHAR(255) NOT NULL,
                created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )
        ");
        $this->database()->execute('CREATE INDEX team_assets_account_kind_idx ON team_assets (account_id, kind)');
        $this->database()->execute('CREATE INDEX team_assets_unit_id_idx ON team_assets (unit_id)');
        $this->database()->execute("
            INSERT INTO team_assets (asset_id, kind, account_id, unit_id, opened_by, created_at, updated_at)
            SELECT order_id, 'order', account_id, unit_id, opened_by, created_at, updated_at FROM team_orders
        ");
        $this->database()->execute('DROP TABLE team_orders');
    }

    public function down(): void
    {
        $this->database()->execute("
            CREATE TABLE team_orders (
                order_id UUID PRIMARY KEY REFERENCES orders (id) ON DELETE CASCADE,
                account_id UUID NOT NULL REFERENCES users (id) ON DELETE CASCADE,
                unit_id UUID REFERENCES team_units (id),
                opened_by VARCHAR(255) NOT NULL,
                created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )
        ");
        $this->database()->execute('CREATE INDEX team_orders_account_id_idx ON team_orders (account_id)');
        $this->database()->execute('CREATE INDEX team_orders_unit_id_idx ON team_orders (unit_id)');
        $this->database()->execute("
            INSERT INTO team_orders (order_id, account_id, unit_id, opened_by, created_at, updated_at)
            SELECT asset_id, account_id, unit_id, opened_by, created_at, updated_at FROM team_assets
            WHERE kind = 'order' AND asset_id IN (SELECT id FROM orders)
        ");
        $this->database()->execute('DROP TABLE team_assets');
    }
}
