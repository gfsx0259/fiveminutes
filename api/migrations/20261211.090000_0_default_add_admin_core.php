<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class AddAdminCore extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        $this->database()->execute("
            ALTER TABLE users
                ADD COLUMN status VARCHAR(16) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'paused', 'blocked')),
                ADD COLUMN admin_roles JSONB,
                ADD COLUMN name VARCHAR(255) NOT NULL DEFAULT ''
        ");
        $this->database()->execute('
            ALTER TABLE invites
                ADD COLUMN admin_roles JSONB,
                ADD COLUMN name VARCHAR(255) NOT NULL DEFAULT \'\'
        ');
        $this->database()->execute("ALTER TABLE organizations ADD COLUMN pipelines JSONB NOT NULL DEFAULT '{}'::jsonb");
        $this->database()->execute('ALTER TABLE orders ADD COLUMN pause_reason VARCHAR(32)');
        $this->database()->execute("
            ALTER TABLE offers
                ADD COLUMN decided_by VARCHAR(255),
                ADD COLUMN decided_at TIMESTAMPTZ,
                ADD COLUMN decision_note VARCHAR(500) NOT NULL DEFAULT ''
        ");
        $this->database()->execute("
            CREATE TABLE companies (
                id UUID PRIMARY KEY,
                organization_id UUID NOT NULL REFERENCES organizations (id) ON DELETE CASCADE,
                role user_role NOT NULL,
                name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL,
                telegram VARCHAR(64) NOT NULL DEFAULT '',
                account_id UUID UNIQUE REFERENCES users (id) ON DELETE SET NULL,
                invite_id UUID REFERENCES invites (id) ON DELETE SET NULL,
                manager_id UUID REFERENCES users (id) ON DELETE SET NULL,
                invited_by VARCHAR(255) NOT NULL DEFAULT '',
                stage VARCHAR(64) NOT NULL,
                stage_since TIMESTAMPTZ NOT NULL,
                markup_percent NUMERIC(5, 2) CHECK (markup_percent >= 0 AND markup_percent <= 100),
                geos JSONB NOT NULL DEFAULT '[]'::jsonb,
                verticals JSONB NOT NULL DEFAULT '[]'::jsonb,
                note TEXT NOT NULL DEFAULT '',
                created_at TIMESTAMPTZ NOT NULL,
                updated_at TIMESTAMPTZ NOT NULL
            )
        ");
        $this->database()->execute('CREATE INDEX companies_organization_idx ON companies (organization_id, role)');
        $this->database()->execute('CREATE UNIQUE INDEX companies_email_idx ON companies (organization_id, lower(email))');
        $this->database()->execute("
            INSERT INTO companies (id, organization_id, role, name, email, account_id, stage, stage_since, created_at, updated_at)
            SELECT gen_random_uuid(), organization_id, role, COALESCE(NULLIF(meta->>'company', ''), email), email, id, 'active', created_at, created_at, NOW()
            FROM users
            WHERE role IN ('partner', 'buyer')
        ");
        $this->database()->execute("UPDATE users SET meta = meta - 'company' WHERE jsonb_typeof(meta) = 'object' AND meta->>'company' IS NOT NULL");
        $this->database()->execute('
            CREATE TABLE company_stage_moves (
                id UUID PRIMARY KEY,
                company_id UUID NOT NULL REFERENCES companies (id) ON DELETE CASCADE,
                stage VARCHAR(64) NOT NULL,
                moved_by VARCHAR(255) NOT NULL,
                note VARCHAR(500) NOT NULL DEFAULT \'\',
                created_at TIMESTAMPTZ NOT NULL
            )
        ');
        $this->database()->execute('CREATE INDEX company_stage_moves_company_idx ON company_stage_moves (company_id, created_at)');
        $this->database()->execute("
            INSERT INTO company_stage_moves (id, company_id, stage, moved_by, created_at)
            SELECT gen_random_uuid(), id, stage, 'System', stage_since FROM companies
        ");
        $this->database()->execute('
            CREATE TABLE company_agreements (
                id UUID PRIMARY KEY,
                company_id UUID NOT NULL REFERENCES companies (id) ON DELETE CASCADE,
                body TEXT NOT NULL,
                created_by VARCHAR(255) NOT NULL,
                created_at TIMESTAMPTZ NOT NULL
            )
        ');
        $this->database()->execute('CREATE INDEX company_agreements_company_idx ON company_agreements (company_id, created_at DESC)');
        $this->database()->execute('
            CREATE TABLE company_checks (
                id UUID PRIMARY KEY,
                organization_id UUID NOT NULL REFERENCES organizations (id) ON DELETE CASCADE,
                pair_key VARCHAR(80) NOT NULL,
                note VARCHAR(500) NOT NULL DEFAULT \'\',
                checked_by VARCHAR(255) NOT NULL,
                created_at TIMESTAMPTZ NOT NULL,
                UNIQUE (organization_id, pair_key)
            )
        ');
        $this->database()->execute("
            CREATE TABLE wallets (
                id UUID PRIMARY KEY,
                organization_id UUID NOT NULL REFERENCES organizations (id) ON DELETE CASCADE,
                account_id UUID NOT NULL REFERENCES users (id) ON DELETE CASCADE,
                direction VARCHAR(8) NOT NULL CHECK (direction IN ('in', 'out')),
                method VARCHAR(32) NOT NULL,
                address VARCHAR(500) NOT NULL,
                state VARCHAR(16) NOT NULL DEFAULT 'pending' CHECK (state IN ('pending', 'verified', 'rejected')),
                suspicious BOOLEAN NOT NULL DEFAULT FALSE,
                decided_by VARCHAR(255),
                decided_at TIMESTAMPTZ,
                note VARCHAR(500) NOT NULL DEFAULT '',
                created_at TIMESTAMPTZ NOT NULL,
                UNIQUE (account_id, direction, address)
            )
        ");
        $this->database()->execute('CREATE INDEX wallets_organization_idx ON wallets (organization_id, address)');
        $this->database()->execute('ALTER TABLE funds_requests ADD COLUMN wallet_id UUID REFERENCES wallets (id) ON DELETE SET NULL');
        $this->database()->execute('
            CREATE TABLE account_traces (
                id UUID PRIMARY KEY,
                organization_id UUID NOT NULL REFERENCES organizations (id) ON DELETE CASCADE,
                account_id UUID NOT NULL REFERENCES users (id) ON DELETE CASCADE,
                kind VARCHAR(16) NOT NULL,
                trace VARCHAR(255) NOT NULL,
                first_seen_at TIMESTAMPTZ NOT NULL,
                last_seen_at TIMESTAMPTZ NOT NULL,
                UNIQUE (account_id, kind, trace)
            )
        ');
        $this->database()->execute('CREATE INDEX account_traces_trace_idx ON account_traces (organization_id, kind, trace)');
        $this->database()->execute('
            CREATE TABLE admin_events (
                id UUID PRIMARY KEY,
                organization_id UUID NOT NULL REFERENCES organizations (id) ON DELETE CASCADE,
                actor VARCHAR(255) NOT NULL,
                actor_kind VARCHAR(16) NOT NULL,
                as_account VARCHAR(255),
                category VARCHAR(32) NOT NULL,
                message VARCHAR(500) NOT NULL,
                target_kind VARCHAR(32),
                target_id VARCHAR(80),
                target_label VARCHAR(255),
                changes JSONB NOT NULL DEFAULT \'[]\'::jsonb,
                ip VARCHAR(64),
                created_at TIMESTAMPTZ NOT NULL
            )
        ');
        $this->database()->execute('CREATE INDEX admin_events_organization_idx ON admin_events (organization_id, created_at DESC)');
        $this->database()->execute('
            CREATE TABLE notifications (
                id UUID PRIMARY KEY,
                account_id UUID NOT NULL REFERENCES users (id) ON DELETE CASCADE,
                kind VARCHAR(32) NOT NULL,
                title VARCHAR(255) NOT NULL,
                body VARCHAR(1000) NOT NULL DEFAULT \'\',
                path VARCHAR(255) NOT NULL DEFAULT \'\',
                created_at TIMESTAMPTZ NOT NULL,
                read_at TIMESTAMPTZ
            )
        ');
        $this->database()->execute('CREATE INDEX notifications_account_idx ON notifications (account_id, created_at DESC)');
        $this->database()->execute('
            CREATE TABLE lead_fingerprints (
                organization_id UUID NOT NULL REFERENCES organizations (id) ON DELETE CASCADE,
                fingerprint CHAR(64) NOT NULL,
                lead_uuid UUID NOT NULL,
                buyer_id UUID NOT NULL,
                created_at TIMESTAMPTZ NOT NULL,
                PRIMARY KEY (organization_id, fingerprint)
            )
        ');
        $this->database()->execute('
            CREATE TABLE failed_messages (
                id UUID PRIMARY KEY,
                worker VARCHAR(64) NOT NULL,
                payload TEXT NOT NULL,
                error VARCHAR(1000) NOT NULL,
                attempts SMALLINT NOT NULL,
                created_at TIMESTAMPTZ NOT NULL,
                resolved_at TIMESTAMPTZ
            )
        ');
        $this->database()->execute('
            CREATE TABLE stock_blocks (
                id UUID PRIMARY KEY,
                organization_id UUID NOT NULL REFERENCES organizations (id) ON DELETE CASCADE,
                buyer_id UUID NOT NULL REFERENCES users (id) ON DELETE CASCADE,
                vertical VARCHAR(64) NOT NULL,
                country VARCHAR(16) NOT NULL,
                model VARCHAR(8) NOT NULL,
                created_by VARCHAR(255) NOT NULL,
                created_at TIMESTAMPTZ NOT NULL,
                UNIQUE (organization_id, buyer_id, vertical, country, model)
            )
        ');
    }

    public function down(): void
    {
        foreach (['stock_blocks', 'failed_messages', 'lead_fingerprints', 'notifications', 'admin_events', 'account_traces'] as $table) {
            $this->database()->execute("DROP TABLE $table");
        }
        $this->database()->execute('ALTER TABLE funds_requests DROP COLUMN wallet_id');
        foreach (['wallets', 'company_checks', 'company_agreements', 'company_stage_moves', 'companies'] as $table) {
            $this->database()->execute("DROP TABLE $table");
        }
        $this->database()->execute('ALTER TABLE offers DROP COLUMN decided_by, DROP COLUMN decided_at, DROP COLUMN decision_note');
        $this->database()->execute('ALTER TABLE orders DROP COLUMN pause_reason');
        $this->database()->execute('ALTER TABLE organizations DROP COLUMN pipelines');
        $this->database()->execute('ALTER TABLE invites DROP COLUMN admin_roles, DROP COLUMN name');
        $this->database()->execute('ALTER TABLE users DROP COLUMN status, DROP COLUMN admin_roles, DROP COLUMN name');
    }
}
