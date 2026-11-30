<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class AddPostbacks extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        $this->database()->execute("
            CREATE TABLE postbacks (
                id UUID PRIMARY KEY,
                organization_id UUID NOT NULL REFERENCES organizations (id),
                account_id UUID NOT NULL REFERENCES users (id) ON DELETE CASCADE,
                owner_role VARCHAR(16) NOT NULL,
                name VARCHAR(80) NOT NULL,
                event VARCHAR(32) NOT NULL,
                method VARCHAR(8) NOT NULL DEFAULT 'POST',
                url TEXT NOT NULL,
                headers JSONB NOT NULL DEFAULT '{}'::jsonb,
                body TEXT NOT NULL DEFAULT '',
                filters JSONB NOT NULL DEFAULT '[]'::jsonb,
                active BOOLEAN NOT NULL DEFAULT TRUE,
                created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )
        ");
        $this->database()->execute('CREATE INDEX postbacks_account_id_idx ON postbacks (account_id)');
        $this->database()->execute('CREATE INDEX postbacks_organization_event_idx ON postbacks (organization_id, event) WHERE active');
    }

    public function down(): void
    {
        $this->database()->execute('DROP TABLE postbacks');
    }
}
