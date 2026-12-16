<?php

declare(strict_types=1);

namespace App\Migration;

use Cycle\Migrations\Migration;

class AddPresetArchive extends Migration
{
    protected const string DATABASE = 'default';

    public function up(): void
    {
        $this->database()->execute('ALTER TABLE presets ADD COLUMN archived_at TIMESTAMPTZ');
    }

    public function down(): void
    {
        $this->database()->execute('ALTER TABLE presets DROP COLUMN archived_at');
    }
}
