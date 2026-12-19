<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('metals', function (Blueprint $table): void {
            $table->boolean('draft_is_public')->nullable()->after('is_public');
            $table->unsignedInteger('draft_sort_order')->nullable()->after('sort_order');
        });

        DB::table('metals')->orderBy('id')->each(function (object $metal): void {
            DB::table('metals')->where('id', $metal->id)->update([
                'draft_is_public' => (bool) $metal->is_public,
                'draft_sort_order' => (int) $metal->sort_order,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('metals', function (Blueprint $table): void {
            $table->dropColumn(['draft_is_public', 'draft_sort_order']);
        });
    }
};
