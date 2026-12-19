<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('site_settings', 'capital_yen')) {
            Schema::table('site_settings', function (Blueprint $table): void {
                $table->unsignedBigInteger('capital_yen')->nullable()->after('business_description');
            });
        }

        if (! Schema::hasColumn('site_settings', 'corporate_number')) {
            Schema::table('site_settings', function (Blueprint $table): void {
                $table->string('corporate_number', 13)->nullable()->after('capital_yen');
            });
        }

        if (! Schema::hasColumn('site_settings', 'antique_license_authority')) {
            Schema::table('site_settings', function (Blueprint $table): void {
                $table->string('antique_license_authority')->nullable()->after('antique_license');
            });
        }

        if (! Schema::hasColumn('site_settings', 'antique_license_number')) {
            Schema::table('site_settings', function (Blueprint $table): void {
                $table->string('antique_license_number')->nullable()->after('antique_license_authority');
            });
        }

        if (! Schema::hasColumn('site_settings', 'invoice_registration_number')) {
            Schema::table('site_settings', function (Blueprint $table): void {
                $table->string('invoice_registration_number', 14)->nullable()->after('antique_license_number');
            });
        }
    }

    public function down(): void
    {
        $columns = collect([
            'capital_yen',
            'corporate_number',
            'antique_license_authority',
            'antique_license_number',
            'invoice_registration_number',
        ])->filter(fn (string $column): bool => Schema::hasColumn('site_settings', $column))->all();

        if ($columns !== []) {
            Schema::table('site_settings', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }
};
