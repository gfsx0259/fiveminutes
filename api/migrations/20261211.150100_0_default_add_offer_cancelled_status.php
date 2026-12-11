<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class AddOfferCancelledStatus extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        $this->database()->execute("ALTER TYPE offer_status ADD VALUE IF NOT EXISTS 'cancelled'");
    }

    public function down(): void
    {
    }
}
