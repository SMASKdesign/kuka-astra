<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['code', 'slug', 'name', 'english_name', 'symbol', 'unit', 'accent', 'price_source', 'sort_order', 'draft_sort_order', 'is_active', 'is_public', 'draft_is_public'])]
class Metal extends Model
{
    /** @return HasMany<Purity, $this> */
    public function purities(): HasMany
    {
        return $this->hasMany(Purity::class)->orderBy('sort_order');
    }

    /** @return HasMany<ReferencePrice, $this> */
    public function referencePrices(): HasMany
    {
        return $this->hasMany(ReferencePrice::class);
    }

    /** @return HasMany<PricePublication, $this> */
    public function publications(): HasMany
    {
        return $this->hasMany(PricePublication::class)->latest('published_at');
    }

    /** @return HasOne<PricePublication, $this> */
    public function latestPublication(): HasOne
    {
        return $this->hasOne(PricePublication::class)->latestOfMany('published_at');
    }

    public function referencePrice(string $source = 'manual'): ?ReferencePrice
    {
        return $this->referencePrices->firstWhere('source', $source);
    }

    /** 金属ごとの外部の情報源。無ければ手入力のみ。 */
    private const EXTERNAL_SOURCES = [
        'GOLD' => 'tanaka',
        'PLATINUM' => 'tanaka',
        'SILVER' => 'tanaka',
        // 田中の相場ページにパラジウムの掲載が無いため、アプレを情報源にする
        'PALLADIUM' => 'apre',
    ];

    public const SOURCE_LABELS = [
        'tanaka' => '田中貴金属の店頭買取価格',
        'apre' => 'アプレの買取価格',
        'manual' => '手入力',
    ];

    /** この金属に使える外部ソース（tanaka / apre）。無ければ null。 */
    public function externalSource(): ?string
    {
        return self::EXTERNAL_SOURCES[$this->code] ?? null;
    }

    public function externalSourceLabel(): ?string
    {
        $source = $this->externalSource();

        return $source === null ? null : (self::SOURCE_LABELS[$source] ?? $source);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'draft_is_public' => 'boolean',
            'auto_drafted_at' => 'datetime',
        ];
    }
}
