<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 金属を「公開サイトに出すかどうか」だけで切り替えられるようにする。
 *
 * 既存の is_active は取得コマンド（prices:fetch-tanaka / prices:fetch-apre /
 * prices:auto-publish）の対象判定も兼ねている。これを表示の切り替えに使うと、
 * 非表示にした金属の価格取得まで止まってしまう。
 * 代表の判断は「表示だけ止め、裏では取得を続ける」なので、表示用の項目を分ける。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('metals', function (Blueprint $table): void {
            $table->boolean('is_public')->default(true)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('metals', function (Blueprint $table): void {
            $table->dropColumn('is_public');
        });
    }
};
