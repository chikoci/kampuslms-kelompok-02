<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `assignments` MODIFY COLUMN `status` ENUM('draft', 'published', 'closed') NOT NULL DEFAULT 'draft'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::table('assignments')->where('status', 'closed')->update(['status' => 'published']);
            DB::statement("ALTER TABLE `assignments` MODIFY COLUMN `status` ENUM('draft', 'published') NOT NULL DEFAULT 'draft'");
        }
    }
};
