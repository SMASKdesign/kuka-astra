<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 会社情報ページの「代表者」「事業内容」を管理画面から入れられるようにする。
 *
 * 公開サイトを DB へつないだ際、この2項目だけ供給元が無く、
 * 永久に「正式情報提供後に掲載」と出続けてしまうため追加した。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->string('representative')->default('')->after('company_name');
            $table->string('business_description', 500)->default('')->after('representative');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->dropColumn(['representative', 'business_description']);
        });
    }
};
