<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pricing_schedules', function (Blueprint $table): void {
            $table->json('weekdays')->nullable()->after('id');
        });

        // Preserve the existing Monday-Friday behavior until an administrator changes it.
        DB::table('pricing_schedules')->whereNull('weekdays')->update([
            'weekdays' => json_encode([1, 2, 3, 4, 5], JSON_THROW_ON_ERROR),
        ]);
    }

    public function down(): void
    {
        Schema::table('pricing_schedules', function (Blueprint $table): void {
            $table->dropColumn('weekdays');
        });
    }
};
