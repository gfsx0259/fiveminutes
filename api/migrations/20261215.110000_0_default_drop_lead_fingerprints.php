<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class DropLeadFingerprints extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        $this->database()->execute('DROP TABLE lead_fingerprints');
    }

    public function down(): void
    {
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
    }
}
