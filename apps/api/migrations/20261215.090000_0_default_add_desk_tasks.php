<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class AddDeskTasks extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        $this->database()->execute('ALTER TABLE users ADD COLUMN head_id UUID REFERENCES users (id) ON DELETE SET NULL, ADD COLUMN seen_at TIMESTAMPTZ');
        $this->database()->execute('
            CREATE TABLE desk_tasks (
                id UUID PRIMARY KEY,
                organization_id UUID NOT NULL REFERENCES organizations (id) ON DELETE CASCADE,
                kind VARCHAR(32) NOT NULL,
                subject VARCHAR(80) NOT NULL,
                account_ref UUID,
                account_label VARCHAR(255) NOT NULL DEFAULT \'\',
                severity VARCHAR(16) NOT NULL,
                title VARCHAR(255) NOT NULL,
                detail VARCHAR(500) NOT NULL DEFAULT \'\',
                path VARCHAR(255) NOT NULL,
                status VARCHAR(16) NOT NULL,
                assignee_id UUID REFERENCES users (id) ON DELETE SET NULL,
                assigned_at TIMESTAMPTZ NOT NULL,
                taken_at TIMESTAMPTZ,
                done_at TIMESTAMPTZ,
                done_by VARCHAR(255),
                note VARCHAR(1000) NOT NULL DEFAULT \'\',
                created_at TIMESTAMPTZ NOT NULL
            )
        ');
        $this->database()->execute("CREATE UNIQUE INDEX desk_tasks_open_key ON desk_tasks (organization_id, kind, subject) WHERE status <> 'done'");
        $this->database()->execute('CREATE INDEX desk_tasks_done_idx ON desk_tasks (organization_id, done_at DESC)');
    }

    public function down(): void
    {
        $this->database()->execute('DROP TABLE desk_tasks');
        $this->database()->execute('ALTER TABLE users DROP COLUMN head_id, DROP COLUMN seen_at');
    }
}
