<?php

namespace App\Services;

use App\Models\DisplayPrice;
use App\Models\Metal;
use App\Models\PricePublication;
use App\Models\Purity;
use App\Models\ReferencePrice;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * 価格の下書き保存と公開。
 *
 * 表示価格はクライアントから受け取らず、必ず PriceCalculator で計算し直す。
 * 公開時は price_publications と display_prices にその時点の値を焼き付けるので、
 * あとで品位名や係数を変えても、公開済みの掲示内容は動かない。
 */
class PriceManager
{
    public function __construct(
        private PriceCalculator $calculator,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array{version:int, price_source:string, reference_price:string, reason:string, items:array<int, array<string, mixed>>}  $payload
     */
    public function save(Metal $metal, array $payload, User $user, bool $publish): Metal
    {
        return DB::transaction(function () use ($metal, $payload, $user, $publish): Metal {
            if (\Illuminate\Support\Facades\Schema::hasTable('pricing_configurations')) {
                $pricing = DB::table('pricing_configurations')->where('metal_id', $metal->id)->lockForUpdate()->first();
                if ($pricing?->approved !== null) {
                    throw new HttpException(409, 'この金属は新しい価格管理へ移行済みです。基準価格・3区分の設定画面を使用してください。');
                }
            }
            $locked = Metal::query()->whereKey($metal->getKey())->lockForUpdate()->firstOrFail();

            if ((int) $payload['version'] !== (int) $locked->version) {
                throw new HttpException(409, '別の画面で更新されています。再読み込みしてからやり直してください。');
            }

            // 手入力値は参照元に関わらず保存しておく（あとで手入力に切り替えたときのため）
            ReferencePrice::query()->updateOrCreate(
                ['metal_id' => $locked->getKey(), 'source' => 'manual'],
                ['price' => $payload['reference_price'], 'updated_by' => $user->getKey()],
            );

            $source = $payload['price_source'];
            $locked->update(['price_source' => $source]);
            $reference = $this->resolveReference($locked->refresh(), $source, $payload['reference_price']);

            $locked->load('referencePrices');
            $purities = $locked->purities()->with('priceSetting')->get()->keyBy('id');
            $representative = $this->resolveRepresentative($payload['items']);

            $before = [];
            $after = [];
            $snapshots = [];

            foreach ($payload['items'] as $index => $item) {
                $purity = $purities->get((int) $item['id']);
                if (! $purity instanceof Purity) {
                    throw new HttpException(422, 'この金属に属さない品位が含まれています。');
                }

                $calculated = $this->calculator->calculate($reference, $item['coefficient'], $item['adjustment']);
                $before[$purity->code] = $this->snapshotOf($purity);

                $purity->update([
                    'display_name' => trim((string) $item['display_name']),
                    'note' => trim((string) ($item['note'] ?? '')),
                    'is_published' => (bool) $item['is_published'],
                    'is_representative' => (int) $item['id'] === $representative,
                    'sort_order' => ($index + 1) * 10,
                ]);

                $setting = $purity->priceSetting()->updateOrCreate([], [
                    // どの参照元で計算したかを残す。公開スナップショットにもそのまま焼き付く。
                    'source' => $source,
                    'coefficient' => $item['coefficient'],
                    'adjustment' => $item['adjustment'],
                    'calculated_price' => $calculated,
                    'version' => ($purity->priceSetting?->version ?? 0) + 1,
                ]);

                $purity->setRelation('priceSetting', $setting);
                $after[$purity->code] = $this->snapshotOf($purity->refresh());

                if ($purity->is_published) {
                    $snapshots[] = [$purity, $setting, $calculated];
                }
            }

            if ($publish) {
                if ($snapshots === []) {
                    throw new HttpException(422, '公開する品位を1つ以上選んでください。');
                }
                $this->publishSnapshot($locked, $snapshots, $reference, $payload['reason'], $user);
            }

            $locked->increment('version');

            $this->audit->record(
                $publish ? 'prices.published' : 'prices.draft_saved',
                $user,
                $locked,
                $before,
                $after,
                [
                    'metal' => $locked->code,
                    'price_source' => $source,
                    'reference_price' => $reference,
                    'reason' => $payload['reason'],
                ],
            );

            return $locked->refresh();
        }, 3);
    }

    /**
     * 計算に使う基準価格を決める。田中を選んでいるのに未取得なら、黙って手入力にフォールバックせず止める。
     */
    private function resolveReference(Metal $metal, string $source, string $manual): string
    {
        if ($source === 'manual') {
            return $manual;
        }

        $price = $metal->referencePrices->firstWhere('source', $source)?->price;
        if ($price === null) {
            $label = Metal::SOURCE_LABELS[$source] ?? $source;
            throw new HttpException(422, "{$label}をまだ取得できていません。参照元を手入力に変えるか、取得を実行してください。");
        }

        return (string) $price;
    }

    /**
     * @param  array<int, array{0: Purity, 1: \App\Models\PriceSetting, 2: string}>  $snapshots
     */
    private function publishSnapshot(Metal $metal, array $snapshots, string $reference, string $reason, User $user): void
    {
        $publication = PricePublication::query()->create([
            'metal_id' => $metal->getKey(),
            'published_by' => $user->getKey(),
            'reason' => $reason,
            'published_at' => now(),
        ]);

        foreach ($snapshots as [$purity, $setting, $calculated]) {
            DisplayPrice::query()->create([
                'publication_id' => $publication->getKey(),
                'metal_id' => $metal->getKey(),
                'purity_id' => $purity->getKey(),
                'purity_code' => $purity->code,
                'purity_name' => $purity->display_name,
                'note' => $purity->note,
                'is_representative' => $purity->is_representative,
                'source' => $setting->source,
                'reference_price' => $reference,
                'coefficient' => $setting->coefficient,
                'adjustment' => $setting->adjustment,
                'display_price' => $calculated,
                'sort_order' => $purity->sort_order,
            ]);
        }
    }

    /**
     * 代表品位は必ず1つ。指定が無ければ公開する品位の先頭を代表にする。
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function resolveRepresentative(array $items): ?int
    {
        foreach ($items as $item) {
            if (! empty($item['is_representative']) && ! empty($item['is_published'])) {
                return (int) $item['id'];
            }
        }

        foreach ($items as $item) {
            if (! empty($item['is_published'])) {
                return (int) $item['id'];
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function snapshotOf(Purity $purity): array
    {
        return [
            'display_name' => $purity->display_name,
            'note' => $purity->note,
            'is_published' => $purity->is_published,
            'is_representative' => $purity->is_representative,
            'coefficient' => $purity->priceSetting?->coefficient,
            'adjustment' => $purity->priceSetting?->adjustment,
            'calculated_price' => $purity->priceSetting?->calculated_price,
        ];
    }
}
