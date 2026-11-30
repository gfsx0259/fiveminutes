<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class AddCrmAdapters extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        $this->database()->execute("
            CREATE TABLE crm_adapters (
                id UUID PRIMARY KEY,
                organization_id UUID NOT NULL REFERENCES organizations (id),
                slug VARCHAR(64) NOT NULL,
                name VARCHAR(80) NOT NULL,
                fields JSONB NOT NULL DEFAULT '[]'::jsonb,
                push_schema JSONB NOT NULL,
                pull_schema JSONB NULL,
                active BOOLEAN NOT NULL DEFAULT TRUE,
                created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                UNIQUE (organization_id, slug)
            )
        ");
    }

    public function down(): void
    {
        $this->database()->execute('DROP TABLE crm_adapters');
    }
}
