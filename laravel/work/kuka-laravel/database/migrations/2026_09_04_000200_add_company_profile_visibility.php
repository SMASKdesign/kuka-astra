<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 会社概要の「設立」欄と、項目ごとの表示切り替えを持たせる。
 *
 * 表示する項目は profile_visible に JSON で持つ（例：["company_name","founded_on"]）。
 * 会社概要の表に出すかどうかだけを決める設定で、
 * 会社名・所在地・電話番号はフッターやお問い合わせページでも使うため、
 * ここで非表示にしても、それらの導線は従来どおり動く。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->string('founded_on')->default('')->after('representative');
            $table->json('profile_visible')->nullable()->after('business_description');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->dropColumn(['founded_on', 'profile_visible']);
        });
    }
};
