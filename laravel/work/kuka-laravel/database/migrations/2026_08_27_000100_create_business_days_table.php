<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 営業カレンダー。
 *
 * 「毎週水曜が定休」のような繰り返しは site_settings.closed_weekdays に持ち、
 * このテーブルには**例外の日だけ**を入れる。365日分のレコードは作らない。
 *   closed  … 臨時休業（定休日以外の休み）
 *   open    … 臨時営業（定休日だが開ける）
 *   special … 時間変更（開けるが営業時間が違う）
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_days', function (Blueprint $table): void {
            $table->id();
            $table->date('date')->unique();
            $table->enum('type', ['closed', 'open', 'special']);
            $table->string('note')->default('');      // 公開サイトにも出す理由
            $table->time('open_time')->nullable();    // type=special のときだけ使う
            $table->time('close_time')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('date');
        });

        Schema::table('site_settings', function (Blueprint $table): void {
            // 0=日曜 … 6=土曜。定休日の曜日。
            $table->json('closed_weekdays')->nullable()->after('holiday');
            $table->string('calendar_notice')->default('')->after('closed_weekdays');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->dropColumn(['closed_weekdays', 'calendar_notice']);
        });
        Schema::dropIfExists('business_days');
    }
};
