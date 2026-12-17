<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class AddReportAndLookupIndexes extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        $this->database()->execute('CREATE INDEX wallet_transactions_org_kind_created_idx ON wallet_transactions (organization_id, kind, created_at)');
        $this->database()->execute('CREATE INDEX wallet_transactions_org_created_idx ON wallet_transactions (organization_id, created_at)');
        $this->database()->execute('CREATE INDEX wallet_transactions_user_created_idx ON wallet_transactions (user_id, created_at DESC)');
        $this->database()->execute("CREATE INDEX wallet_transactions_fee_lead_idx ON wallet_transactions (lead_uuid) WHERE kind = 'org_platform_fee'");
        $this->database()->execute('DROP INDEX wallet_transactions_organization_id_idx');
        $this->database()->execute('DROP INDEX wallet_transactions_user_id_idx');
        $this->database()->execute('CREATE INDEX live_day_inject_items_lead_latest_idx ON live_day_inject_items (lead_uuid, id DESC)');
        $this->database()->execute("CREATE UNIQUE INDEX users_api_key_uidx ON users ((meta->>'apiKey')) WHERE meta->>'apiKey' IS NOT NULL");
    }

    public function down(): void
    {
        $this->database()->execute('DROP INDEX IF EXISTS users_api_key_uidx');
        $this->database()->execute('DROP INDEX IF EXISTS live_day_inject_items_lead_latest_idx');
        $this->database()->execute('CREATE INDEX wallet_transactions_user_id_idx ON wallet_transactions (user_id)');
        $this->database()->execute('CREATE INDEX wallet_transactions_organization_id_idx ON wallet_transactions (organization_id)');
        $this->database()->execute('DROP INDEX IF EXISTS wallet_transactions_fee_lead_idx');
        $this->database()->execute('DROP INDEX IF EXISTS wallet_transactions_user_created_idx');
        $this->database()->execute('DROP INDEX IF EXISTS wallet_transactions_org_created_idx');
        $this->database()->execute('DROP INDEX IF EXISTS wallet_transactions_org_kind_created_idx');
    }
}
