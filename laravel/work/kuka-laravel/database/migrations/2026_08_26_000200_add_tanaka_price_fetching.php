<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 田中貴金属からの価格自動取得。
 *
 * 参照値は金属ごとに「田中の店頭買取価格」か「手入力」かを選ぶ（metals.price_source）。
 * パラジウムは田中の相場ページに掲載が無いので手入力のまま。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('metals', function (Blueprint $table): void {
            $table->string('price_source', 16)->default('manual')->after('accent');
            // 自動公開の可否判定用。自動下書きの直後から version が動いていなければ人手の変更なし。
            $table->timestamp('auto_drafted_at')->nullable()->after('version');
            $table->unsignedBigInteger('auto_draft_version')->nullable()->after('auto_drafted_at');
        });

        Schema::create('price_fetch_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('source', 16)->default('tanaka');
            $table->foreignId('metal_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', ['success', 'failed', 'skipped']);
            $table->date('source_date')->nullable();              // 田中が公表している価格の日付
            $table->decimal('purchase_price', 18, 4)->nullable(); // 店頭買取価格（参照値に採用する値）
            $table->decimal('retail_price', 18, 4)->nullable();   // 店頭小売価格（採用しないが記録する）
            $table->decimal('purchase_diff', 18, 4)->nullable();  // 買取価格の前日比
            $table->decimal('retail_diff', 18, 4)->nullable();    // 小売価格の前日比
            $table->string('message')->nullable();
            $table->timestamps();
            $table->index(['metal_id', 'created_at']);
            $table->index(['source', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_fetch_logs');
        Schema::table('metals', function (Blueprint $table): void {
            $table->dropColumn(['price_source', 'auto_drafted_at', 'auto_draft_version']);
        });
    }
};
