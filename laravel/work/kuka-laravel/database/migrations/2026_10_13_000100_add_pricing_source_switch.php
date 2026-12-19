<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_source_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('precious_group_source', 16);
            $table->unsignedBigInteger('version');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('pricing_update_slots', function (Blueprint $table): void {
            $table->json('source_plan')->nullable();
            $table->unsignedBigInteger('source_setting_version')->nullable();
        });

        Schema::table('pricing_quotes', function (Blueprint $table): void {
            $table->unsignedBigInteger('source_setting_version')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('pricing_quotes', function (Blueprint $table): void {
            $table->dropIndex(['source_setting_version']);
            $table->dropColumn('source_setting_version');
        });
        Schema::table('pricing_update_slots', function (Blueprint $table): void {
            $table->dropColumn(['source_plan', 'source_setting_version']);
        });
        Schema::dropIfExists('pricing_source_settings');
    }
};
