<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 公開サイトは4言語ある。どの言語から届いた問い合わせかを残す。
 * 返信を何語で書けばよいかが、本文を読む前に分かるようにするため。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->string('locale', 5)->default('ja')->after('customer_type');
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->dropColumn('locale');
        });
    }
};
