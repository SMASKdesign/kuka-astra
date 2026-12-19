<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_configurations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('metal_id')->unique()->constrained()->restrictOnDelete();
            $table->json('draft');
            $table->json('approved')->nullable();
            $table->unsignedBigInteger('version')->default(1);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
        Schema::create('pricing_quotes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('metal_id')->constrained()->restrictOnDelete();
            $table->string('source', 32);
            $table->decimal('price', 18, 4);
            $table->timestamp('source_published_at');
            $table->timestamp('fetched_at');
            $table->timestamp('created_at');
            $table->index(['metal_id', 'fetched_at']);
        });
        Schema::create('pricing_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('metal_id')->constrained()->restrictOnDelete();
            $table->string('run_key', 191)->unique();
            $table->string('source', 32);
            $table->timestamp('source_published_at');
            $table->timestamp('fetched_at');
            $table->decimal('external_price', 18, 4);
            $table->unsignedBigInteger('baseline');
            $table->json('configuration');
            $table->json('prices');
            $table->timestamp('published_at');
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('mode', 16);
            $table->date('morning_date')->nullable();
            $table->unique(['metal_id', 'morning_date']);
            $table->index(['metal_id', 'published_at']);
        });
        Schema::create('pricing_schedules', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->json('times');
            $table->boolean('enabled')->default(false);
            $table->unsignedBigInteger('version')->default(1);
            $table->timestamps();
        });
        DB::table('pricing_schedules')->insert([
            'id' => 1, 'times' => json_encode(['10:15']), 'enabled' => false,
            'version' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Copy existing formulas as drafts only. No new prices are published by this migration.
        foreach (DB::table('metals')->get() as $metal) {
            $purities = DB::table('purities')->leftJoin('price_settings', 'purities.id', '=', 'price_settings.purity_id')
                ->where('purities.metal_id', $metal->id)->whereNull('purities.deleted_at')->orderBy('purities.sort_order')
                ->select('purities.*', 'price_settings.coefficient', 'price_settings.adjustment')->get();
            $representative = $purities->firstWhere('is_representative', true) ?? $purities->first();
            $items = $purities->map(fn ($row) => [
                'key' => 'legacy:'.$row->id, 'display_name' => $row->display_name, 'note' => $row->note,
                'coefficient' => (string) ($row->coefficient ?? '1'), 'adjustment' => (string) ($row->adjustment ?? '0'),
                'x_source' => 'external', 'is_published' => (bool) $row->is_published, 'sort_order' => (int) $row->sort_order,
            ])->all();
            DB::table('pricing_configurations')->insert([
                'metal_id' => $metal->id,
                'draft' => json_encode([
                    'baseline' => ['coefficient' => (string) ($representative?->coefficient ?? '1'), 'adjustment' => (string) ($representative?->adjustment ?? '0')],
                    'categories' => [
                        'business' => ['enabled' => false, 'items' => []],
                        'general' => ['enabled' => true, 'items' => $items],
                        'sales' => ['enabled' => false, 'items' => []],
                    ],
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'version' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_runs');
        Schema::dropIfExists('pricing_quotes');
        Schema::dropIfExists('pricing_configurations');
        Schema::dropIfExists('pricing_schedules');
    }
};
