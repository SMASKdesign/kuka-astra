<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('roles')->where('code', 'super_admin')->update([
                'name' => 'KUKA 業務管理者',
                'updated_at' => now(),
            ]);
            DB::table('roles')->where('code', 'system_admin')->update([
                'name' => 'SMASK システム管理者',
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            DB::table('roles')->where('code', 'super_admin')->update([
                'name' => '最高管理者',
                'updated_at' => now(),
            ]);
            DB::table('roles')->where('code', 'system_admin')->update([
                'name' => 'システム管理者（SMASK）',
                'updated_at' => now(),
            ]);
        });
    }
};
