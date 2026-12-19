<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('site_settings') || ! Schema::hasColumn('site_settings', 'profile_visible')) {
            return;
        }

        DB::table('site_settings')
            ->where(function ($query): void {
                $query->whereNull('profile_visible')
                    ->orWhereJsonLength('profile_visible', 0);
            })
            ->update([
                'profile_visible' => json_encode([
                    'company_name',
                    'representative',
                    'corporate_number',
                    'address',
                ], JSON_UNESCAPED_UNICODE),
            ]);
    }

    public function down(): void
    {
        // Existing visibility choices cannot be distinguished safely from initialized defaults.
    }
};
