<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class AddFundsRequests extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        foreach (['deposit', 'withdrawal', 'withdrawal_return'] as $kind) {
            $this->database()->execute("ALTER TYPE wallet_transaction_kind ADD VALUE IF NOT EXISTS '$kind'");
        }
        $this->database()->execute("
            CREATE TABLE funds_requests (
                id UUID PRIMARY KEY,
                organization_id UUID NOT NULL REFERENCES organizations (id) ON DELETE CASCADE,
                account_id UUID NOT NULL REFERENCES users (id) ON DELETE CASCADE,
                kind VARCHAR(16) NOT NULL,
                status VARCHAR(16) NOT NULL,
                method VARCHAR(32) NOT NULL,
                amount_cents INTEGER NOT NULL CHECK (amount_cents > 0),
                settled_cents INTEGER,
                reference VARCHAR(255),
                destination VARCHAR(500),
                comment VARCHAR(500),
                payout_reference VARCHAR(255),
                note VARCHAR(500),
                requested_by VARCHAR(255) NOT NULL,
                resolved_by VARCHAR(255),
                created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                resolved_at TIMESTAMPTZ
            )
        ");
        $this->database()->execute('CREATE INDEX funds_requests_account_idx ON funds_requests (account_id, created_at DESC)');
        $this->database()->execute('CREATE INDEX funds_requests_organization_idx ON funds_requests (organization_id, status, created_at DESC)');
        $this->database()->execute("CREATE UNIQUE INDEX funds_requests_deposit_reference_idx ON funds_requests (organization_id, reference) WHERE kind = 'deposit' AND status IN ('pending', 'completed')");
        $this->database()->execute("ALTER TABLE organizations ADD COLUMN funding_details JSONB NOT NULL DEFAULT '{}'::jsonb");
    }

    public function down(): void
    {
        $this->database()->execute('ALTER TABLE organizations DROP COLUMN funding_details');
        $this->database()->execute('DROP TABLE funds_requests');
    }
}
