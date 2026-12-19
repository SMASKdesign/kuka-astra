<?php

namespace Database\Seeders;

use App\Models\DisplayPrice;
use App\Models\Metal;
use App\Models\PricePublication;
use App\Models\PriceSetting;
use App\Models\Purity;
use App\Models\ReferencePrice;
use App\Models\User;
use App\Services\PriceCalculator;
use App\Services\Pricing\PricingConfigurationSchema;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 金属・品位・係数の初期データを投入する。定義は database/seeders/data/metals.json。
 *
 * **本番では構造と係数だけを入れ、価格は入れない。**
 * 参考価格はスクレイピング（prices:fetch-tanaka / prices:fetch-apre）が入れるものであり、
 * 開発用の価格を本番へ持ち込むと、実勢とかけ離れた値が公開されてしまう。
 *
 * 係数は買取マージンを含む商売の条件そのもの。**公開前に必ず見直すこと。**
 */
class PriceSeeder extends Seeder
{
    /** ローカルで画面を確認するための参照価格。本番では使わない。 */
    private const DEVELOPMENT_REFERENCES = [
        'GOLD' => '12345',
        'SILVER' => '123',
        'PLATINUM' => '4321',
        'PALLADIUM' => '3210',
    ];

    public function run(PriceCalculator $calculator): void
    {
        $definitions = json_decode(
            (string) file_get_contents(database_path('seeders/data/metals.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        )['metals'];

        $publisher = User::query()->orderBy('id')->first();
        // 本番では開発用の価格・公開スナップショットを作らない
        $seedPrices = ! app()->isProduction();

        foreach ($definitions as $definition) {
            $metal = Metal::query()->updateOrCreate(['code' => $definition['code']], [
                'slug' => $definition['slug'],
                'name' => $definition['name'],
                'english_name' => $definition['english_name'],
                'symbol' => $definition['symbol'],
                'unit' => $definition['unit'],
                'accent' => $definition['accent'],
                'price_source' => $definition['price_source'],
                'sort_order' => $definition['sort_order'],
                'is_active' => true,
            ]);
            if ($metal->draft_is_public === null || $metal->draft_sort_order === null) {
                $metal->update([
                    'draft_is_public' => (bool) $metal->is_public,
                    'draft_sort_order' => (int) $metal->sort_order,
                ]);
            }

            $reference = self::DEVELOPMENT_REFERENCES[$definition['code']];
            if ($seedPrices) {
                ReferencePrice::query()->updateOrCreate(
                    ['metal_id' => $metal->id, 'source' => 'manual'],
                    ['price' => $reference, 'updated_by' => $publisher?->id],
                );
            }

            $snapshots = [];
            $initialItems = [];
            $representative = null;
            foreach ($definition['purities'] as $grade) {
                $purity = Purity::query()->updateOrCreate(
                    ['metal_id' => $metal->id, 'code' => $grade['code']],
                    [
                        'display_name' => $grade['display_name'],
                        'note' => $grade['note'],
                        'is_representative' => $grade['is_representative'],
                        'is_published' => $grade['is_published'],
                        'sort_order' => $grade['sort_order'],
                    ],
                );

                // 本番では価格を持たせない（取得前に計算結果があると、実勢と違う値が出回る）
                $calculated = $seedPrices
                    ? $calculator->calculate($reference, $grade['coefficient'], $grade['adjustment'])
                    : null;

                PriceSetting::query()->updateOrCreate(['purity_id' => $purity->id], [
                    'source' => $metal->price_source,
                    'coefficient' => $grade['coefficient'],
                    'adjustment' => $grade['adjustment'],
                    'calculated_price' => $calculated,
                ]);

                $initialItems[] = [
                    'key' => 'legacy:'.$purity->id, 'display_name' => $purity->display_name,
                    'note' => $purity->note ?? '', 'coefficient' => (string) $grade['coefficient'],
                    'adjustment' => (string) $grade['adjustment'], 'x_source' => 'external',
                    'is_published' => (bool) $purity->is_published, 'sort_order' => (int) $purity->sort_order,
                    'value_mode' => 'calculated', 'manual_price' => null,
                ];
                if ($representative === null || $purity->is_representative) $representative = $grade;

                if ($purity->is_published) {
                    $snapshots[] = [$purity, $grade, $calculated];
                }
            }

            // Fresh installations get the same structural defaults in every category.
            // Never overwrite an existing draft, approval, or published price.
            $initialConfiguration = PricingConfigurationSchema::toV2([
                'baseline' => ['coefficient' => (string) ($representative['coefficient'] ?? '1'),
                    'adjustment' => (string) ($representative['adjustment'] ?? '0'),
                    'mode' => 'auto', 'manual_price' => null],
                'categories' => [
                    'business' => ['enabled' => false, 'items' => $initialItems],
                    'general' => ['enabled' => true, 'items' => $initialItems],
                    'sales' => ['enabled' => false, 'items' => $initialItems],
                ],
            ]);
            DB::table('pricing_configurations')->insertOrIgnore([
                'metal_id' => $metal->id,
                'draft' => json_encode($initialConfiguration, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'schema_version' => PricingConfigurationSchema::VERSION,
                'version' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);

            if (! $seedPrices) {
                $this->command?->info(sprintf(
                    '%s：品位 %d 件を登録（価格は未投入。取得コマンドを実行してください）',
                    $metal->name,
                    count($definition['purities']),
                ));

                continue;
            }

            // 開発時のみ、1回目の公開として積んでおく（公開サイトが読む先を用意するため）
            $metal->publications()->delete();
            $publication = PricePublication::query()->create([
                'metal_id' => $metal->id,
                'published_by' => $publisher?->id,
                'reason' => '開発用データの初期取り込み',
                'published_at' => now(),
            ]);

            foreach ($snapshots as [$purity, $grade, $calculated]) {
                DisplayPrice::query()->create([
                    'publication_id' => $publication->id,
                    'metal_id' => $metal->id,
                    'purity_id' => $purity->id,
                    'purity_code' => $purity->code,
                    'purity_name' => $purity->display_name,
                    'note' => $purity->note,
                    'is_representative' => $purity->is_representative,
                    'source' => 'manual',
                    'reference_price' => $reference,
                    'coefficient' => $grade['coefficient'],
                    'adjustment' => $grade['adjustment'],
                    'display_price' => $calculated,
                    'sort_order' => $purity->sort_order,
                ]);
            }

            $this->command?->info(sprintf(
                '%s：品位 %d 件（公開 %d 件）／参考価格 %s',
                $metal->name,
                count($definition['purities']),
                count($snapshots),
                $reference,
            ));
        }
    }
}
