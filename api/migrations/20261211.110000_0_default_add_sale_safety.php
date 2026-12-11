<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class AddSaleSafety extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        $this->database()->execute('
            ALTER TABLE lead_placements
                ADD COLUMN charged_at TIMESTAMPTZ,
                ADD COLUMN announced_at TIMESTAMPTZ
        ');
        $this->database()->execute("
            UPDATE lead_placements p
            SET charged_at = c.created_at, announced_at = p.sold_at
            FROM wallet_settlement_claims c
            WHERE c.lead_uuid = p.lead_uuid AND c.kind IN ('cpl_delivered', 'cpa_partner_charge') AND p.sold_at IS NOT NULL
        ");
        $this->database()->execute('UPDATE lead_placements SET announced_at = sold_at WHERE sold_at IS NOT NULL AND announced_at IS NULL');
        $this->database()->execute('CREATE INDEX lead_placements_uncharged_idx ON lead_placements (seller_id) WHERE sold_at IS NOT NULL AND charged_at IS NULL');
        $this->database()->execute('CREATE INDEX lead_placements_unannounced_idx ON lead_placements (sold_at) WHERE sold_at IS NOT NULL AND announced_at IS NULL');
        $this->database()->execute('
            ALTER TABLE lead_conversion_notes
                ADD COLUMN id UUID NOT NULL DEFAULT gen_random_uuid(),
                DROP CONSTRAINT lead_conversion_notes_pkey,
                ADD PRIMARY KEY (id)
        ');
        $this->database()->execute('CREATE INDEX lead_conversion_notes_lead_idx ON lead_conversion_notes (lead_uuid, created_at)');
        $this->database()->execute("
            ALTER TABLE failed_messages
                ADD COLUMN organization_id UUID,
                ADD COLUMN lead_uuid UUID,
                ADD COLUMN topic VARCHAR(255) NOT NULL DEFAULT '',
                ADD COLUMN consumer_group VARCHAR(255) NOT NULL DEFAULT '',
                ADD COLUMN message_key VARCHAR(255) NOT NULL DEFAULT ''
        ");
        $this->database()->execute('CREATE INDEX failed_messages_organization_idx ON failed_messages (organization_id, created_at DESC)');
        $this->database()->execute('CREATE INDEX orders_partner_open_idx ON orders (partner_id, status) WHERE status <> \'finished\'');
    }

    public function down(): void
    {
        $this->database()->execute('DROP INDEX orders_partner_open_idx');
        $this->database()->execute('DROP INDEX failed_messages_organization_idx');
        $this->database()->execute('
            ALTER TABLE failed_messages
                DROP COLUMN organization_id, DROP COLUMN lead_uuid, DROP COLUMN topic, DROP COLUMN consumer_group, DROP COLUMN message_key
        ');
        $this->database()->execute('DROP INDEX lead_conversion_notes_lead_idx');
        $this->database()->execute('
            DELETE FROM lead_conversion_notes n
            USING lead_conversion_notes newer
            WHERE newer.lead_uuid = n.lead_uuid AND (newer.created_at, newer.id) > (n.created_at, n.id)
        ');
        $this->database()->execute('
            ALTER TABLE lead_conversion_notes
                DROP CONSTRAINT lead_conversion_notes_pkey,
                DROP COLUMN id,
                ADD PRIMARY KEY (lead_uuid)
        ');
        $this->database()->execute('DROP INDEX lead_placements_unannounced_idx');
        $this->database()->execute('DROP INDEX lead_placements_uncharged_idx');
        $this->database()->execute('ALTER TABLE lead_placements DROP COLUMN charged_at, DROP COLUMN announced_at');
    }
}
