<?php

use App\Services\Pricing\PricingConfigurationSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = true;

    public function up(): void
    {
        $rows = DB::table('pricing_configurations')
            ->join('metals', 'metals.id', '=', 'pricing_configurations.metal_id')
            ->orderBy('pricing_configurations.id')
            ->get(['pricing_configurations.*', 'metals.code']);

        $expected = ['GOLD', 'PALLADIUM', 'PLATINUM', 'SILVER'];
        $actual = $rows->pluck('code')->sort()->values()->all();
        // A brand-new installation has no metals until PriceSeeder runs. Any
        // non-empty partial set is unsafe and must be repaired explicitly.
        if ($actual !== [] && $actual !== $expected) {
            throw new RuntimeException('Phase 1 requires exactly the four approved pricing metals.');
        }

        // Validate and prepare every value before the first DDL statement. This
        // makes malformed legacy data fail without a partially upgraded schema.
        $prepared = [];
        foreach ($rows as $row) {
            $draft = PricingConfigurationSchema::toV2(
                json_decode($row->draft, true, 512, JSON_THROW_ON_ERROR)
            );
            $approved = $row->approved === null ? null : PricingConfigurationSchema::toV2(
                json_decode($row->approved, true, 512, JSON_THROW_ON_ERROR)
            );
            $auto = $row->auto_baseline === null ? null : (int) $row->auto_baseline;
            $prepared[(int) $row->id] = [
                'draft' => $draft,
                'approved' => $approved,
                'auto_baselines' => $auto === null ? null : array_fill_keys(PricingConfigurationSchema::TIERS, $auto),
            ];
        }

        Schema::table('pricing_configurations', function (Blueprint $table): void {
            $table->unsignedTinyInteger('schema_version')->default(1);
            $table->json('auto_baselines')->nullable();
        });
        Schema::table('pricing_runs', function (Blueprint $table): void {
            $table->unsignedTinyInteger('schema_version')->default(1);
            $table->unsignedBigInteger('configuration_version')->nullable();
        });
        Schema::table('pricing_public_snapshots', function (Blueprint $table): void {
            $table->unsignedTinyInteger('schema_version')->default(1);
            $table->json('configuration_versions')->nullable();
        });
        Schema::create('pricing_tier_daily_baselines', function (Blueprint $table): void {
            $table->id();
            $table->date('price_date');
            $table->foreignId('metal_id')->constrained()->restrictOnDelete();
            $table->string('tier_key', 16);
            $table->foreignId('public_snapshot_id')->constrained('pricing_public_snapshots')->restrictOnDelete();
            $table->unsignedBigInteger('baseline');
            $table->foreignId('previous_baseline_id')->nullable()
                ->constrained('pricing_tier_daily_baselines')->nullOnDelete();
            $table->string('captured_slot_key', 32);
            $table->timestamp('created_at');
            $table->unique(['price_date', 'metal_id', 'tier_key']);
            $table->index(['metal_id', 'tier_key', 'price_date']);
        });

        foreach ($prepared as $id => $values) {
            DB::table('pricing_configurations')->where('id', $id)->update([
                'draft' => json_encode($values['draft'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'approved' => $values['approved'] === null ? null
                    : json_encode($values['approved'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'schema_version' => PricingConfigurationSchema::VERSION,
                'auto_baselines' => $values['auto_baselines'] === null ? null
                    : json_encode($values['auto_baselines'], JSON_THROW_ON_ERROR),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pricing_configurations', 'schema_version')) {
            foreach (DB::table('pricing_configurations')->where('schema_version', 2)->get() as $row) {
                $draft = PricingConfigurationSchema::legacyView(
                    json_decode($row->draft, true, 512, JSON_THROW_ON_ERROR)
                );
                $approved = $row->approved === null ? null : PricingConfigurationSchema::legacyView(
                    json_decode($row->approved, true, 512, JSON_THROW_ON_ERROR)
                );
                DB::table('pricing_configurations')->where('id', $row->id)->update([
                    'draft' => json_encode($draft, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'approved' => $approved === null ? null
                        : json_encode($approved, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ]);
            }
        }

        Schema::dropIfExists('pricing_tier_daily_baselines');
        Schema::table('pricing_public_snapshots', function (Blueprint $table): void {
            $table->dropColumn(['schema_version', 'configuration_versions']);
        });
        Schema::table('pricing_runs', function (Blueprint $table): void {
            $table->dropColumn(['schema_version', 'configuration_version']);
        });
        Schema::table('pricing_configurations', function (Blueprint $table): void {
            $table->dropColumn(['schema_version', 'auto_baselines']);
        });
    }
};
