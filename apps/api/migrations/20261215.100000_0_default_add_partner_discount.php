<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class AddPartnerDiscount extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        $this->database()->execute('
            ALTER TABLE companies
                ADD COLUMN discount_percent NUMERIC(5, 2)
                CHECK (discount_percent >= 0 AND discount_percent <= 100)
        ');
        $this->database()->execute('
            ALTER TABLE lead_placements
                ADD COLUMN partner_pays_cents INTEGER,
                ADD COLUMN platform_fee_cents INTEGER
        ');
    }

    public function down(): void
    {
        $this->database()->execute('ALTER TABLE lead_placements DROP COLUMN platform_fee_cents, DROP COLUMN partner_pays_cents');
        $this->database()->execute('ALTER TABLE companies DROP COLUMN discount_percent');
    }
}
