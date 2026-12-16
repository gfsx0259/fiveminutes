<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class AddCrmConnections extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        $this->database()->execute("
            CREATE TABLE crm_connections (
                id UUID PRIMARY KEY,
                organization_id UUID NOT NULL REFERENCES organizations (id),
                account_id UUID NOT NULL REFERENCES users (id) ON DELETE CASCADE,
                adapter_id UUID NOT NULL REFERENCES crm_adapters (id),
                name VARCHAR(80) NOT NULL,
                scope VARCHAR(8) NOT NULL DEFAULT 'all',
                values JSONB NOT NULL DEFAULT '{}'::jsonb,
                active BOOLEAN NOT NULL DEFAULT TRUE,
                created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )
        ");
        $this->database()->execute('CREATE INDEX crm_connections_account_id_idx ON crm_connections (account_id)');
        $this->database()->execute('CREATE INDEX crm_connections_adapter_id_idx ON crm_connections (adapter_id)');
    }

    public function down(): void
    {
        $this->database()->execute('DROP TABLE crm_connections');
    }
}
