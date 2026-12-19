<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The original enum is a database CHECK constraint on SQLite and an
        // ENUM on MySQL. The application allowlist remains authoritative;
        // a string column lets future approved categories be delivered by a
        // forward migration without rewriting the historical create migration.
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->string('category')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Forward-only: reverting the column to the historical enum could
        // destroy or reject inquiries stored with the privacy category.
    }
};
