<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 買取参考価格の管理テーブル。
 *
 * 価格は入力させず、必ず FLOOR(参考価格 × 係数 + 調整額) をサーバー側で計算する。
 * 下書き（price_settings）と公開（price_publications + display_prices）を分け、
 * 公開のたびにスナップショットを積む。公開サイトは常に最新スナップショットだけを見る。
 * 変更の記録は既存の audit_logs（before_json / after_json を持つ）に寄せる。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metals', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();          // GOLD / SILVER / PLATINUM / PALLADIUM
            $table->string('slug', 32)->unique();          // 公開URL・アンカー用（gold など）
            $table->string('name');                        // 金
            $table->string('english_name', 64);            // GOLD
            $table->string('symbol', 8);                   // Au
            $table->string('unit', 16)->default('円/g');
            $table->string('accent', 16)->default('#bf7d22');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('version')->default(1);   // 楽観ロック
            $table->timestamps();
        });

        Schema::create('purities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('metal_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32);                    // K24 / SV925 など
            $table->string('display_name');                // 純金
            $table->string('note')->default('');
            $table->boolean('is_representative')->default(false);  // カードに出す代表品位
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['metal_id', 'code']);
        });

        Schema::create('reference_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('metal_id')->constrained()->cascadeOnDelete();
            // 今は手入力のみ。将来 'market' 等を足せるよう文字列にしておく。
            $table->string('source', 16)->default('manual');
            $table->decimal('price', 18, 4)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['metal_id', 'source']);
        });

        Schema::create('price_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purity_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('source', 16)->default('manual');
            $table->decimal('coefficient', 12, 6);
            $table->bigInteger('adjustment')->default(0);
            $table->unsignedBigInteger('calculated_price')->nullable();   // 下書きの計算結果
            $table->unsignedBigInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('price_publications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('metal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 500);
            $table->timestamp('published_at');
            $table->timestamps();
            $table->index(['metal_id', 'published_at']);
        });

        Schema::create('display_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('publication_id')->constrained('price_publications')->cascadeOnDelete();
            $table->foreignId('metal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purity_id')->nullable()->constrained()->nullOnDelete();
            // 公開時点の値をそのまま残す。あとで品位名を変えても過去の掲示は変わらない。
            $table->string('purity_code', 32);
            $table->string('purity_name');
            $table->string('note')->default('');
            $table->boolean('is_representative')->default(false);
            $table->string('source', 16);
            $table->decimal('reference_price', 18, 4);
            $table->decimal('coefficient', 12, 6);
            $table->bigInteger('adjustment');
            $table->unsignedBigInteger('display_price');
            $table->unsignedInteger('sort_order');
            $table->timestamps();
            $table->index(['metal_id', 'publication_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('display_prices');
        Schema::dropIfExists('price_publications');
        Schema::dropIfExists('price_settings');
        Schema::dropIfExists('reference_prices');
        Schema::dropIfExists('purities');
        Schema::dropIfExists('metals');
    }
};
