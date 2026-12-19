<?php

namespace App\Console\Commands;

use App\Models\Metal;
use App\Services\Tanaka\AutoPriceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * 当日の自動下書き以降、人手で触られていない金属だけを公開する。
 * 担当者が朝のうちに手で直した金属は、ここでは公開しない（上書きしない）。
 */
class AutoPublishPrices extends Command
{
    protected $signature = 'prices:auto-publish';

    protected $description = '自動取得した下書きのうち、人手の変更が入っていないものを公開する';

    public function handle(AutoPriceService $auto): int
    {
        if (Schema::hasTable('pricing_public_snapshots')) {
            $this->error('旧金属別公開コマンドはvNextでは停止しました。4金属一括の価格更新Slotを使用してください。');
            return self::FAILURE;
        }
        $today = now()->timezone('Asia/Tokyo')->toDateString();

        foreach (Metal::query()->where('is_active', true)->whereIn('price_source', ['tanaka', 'apre'])->orderBy('sort_order')->get() as $metal) {
            $result = $auto->autoPublish($metal, "相場の自動公開（{$today}）");

            if ($result === 'published') {
                $this->info("{$metal->name}：公開しました");
            } else {
                $this->line("{$metal->name}：".str_replace('skipped:', '見送り：', $result));
            }
        }

        return self::SUCCESS;
    }
}
