<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class AddAdminControl extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        $this->database()->execute('ALTER TABLE offers ADD COLUMN requested_volume INTEGER');
        $this->database()->execute('ALTER TABLE funds_requests ADD COLUMN sender VARCHAR(500)');
        $this->database()->execute('ALTER TABLE crm_connections ADD COLUMN held BOOLEAN NOT NULL DEFAULT FALSE, ADD COLUMN alerted_at TIMESTAMPTZ');
        $this->database()->execute('CREATE INDEX funds_requests_wallet_idx ON funds_requests (wallet_id)');
    }

    public function down(): void
    {
        $this->database()->execute('DROP INDEX funds_requests_wallet_idx');
        $this->database()->execute('ALTER TABLE crm_connections DROP COLUMN held, DROP COLUMN alerted_at');
        $this->database()->execute('ALTER TABLE funds_requests DROP COLUMN sender');
        $this->database()->execute('ALTER TABLE offers DROP COLUMN requested_volume');
    }
}
