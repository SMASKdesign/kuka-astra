<?php

namespace App\Console\Commands;

use App\Models\Metal;
use App\Models\PriceFetchLog;
use App\Services\Apre\ApreFetchException;
use App\Services\Apre\AprePriceFetcher;
use App\Services\Apre\AprePriceParser;
use App\Services\Tanaka\AutoPriceService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * アプレの買取相場からパラジウム価格を取得し、参照値の更新と下書きの再算出まで行う。
 * 公開はしない（公開は prices:auto-publish が、人手で触られていない金属だけ実施する）。
 *
 * 田中の相場ページにはパラジウムの掲載が無いため、この金属だけ情報源が別になっている。
 */
class FetchAprePrices extends Command
{
    protected $signature = 'prices:fetch-apre';

    protected $description = 'アプレのページからパラジウムの買取価格を取得し、参照値の更新と下書き再算出を行う';

    public function handle(AprePriceFetcher $fetcher, AprePriceParser $parser, AutoPriceService $auto): int
    {
        $metal = Metal::query()->where('code', 'PALLADIUM')->where('is_active', true)->first();
        if ($metal === null) {
            $this->warn('パラジウムが登録されていない、または無効です。');

            return self::SUCCESS;
        }

        try {
            $result = $parser->parse($fetcher->fetch());
        } catch (ApreFetchException $e) {
            PriceFetchLog::query()->create([
                'source' => 'apre', 'metal_id' => $metal->getKey(), 'status' => 'failed', 'message' => $e->getMessage(),
            ]);
            $this->error('取得失敗：'.$e->getMessage());

            return self::FAILURE;
        }

        $today = now()->timezone('Asia/Tokyo')->toDateString();
        $sourceDate = $result['date']->toDateString();

        if ($sourceDate !== $today) {
            // 未更新のときに前日の値を当日として扱わない（田中と同じ方針）
            PriceFetchLog::query()->create([
                'source' => 'apre', 'metal_id' => $metal->getKey(), 'status' => 'skipped', 'source_date' => $sourceDate,
                'message' => "アプレの発表日 {$sourceDate} が当日 {$today} ではないためスキップ",
            ]);
            $this->warn("アプレの発表日 {$sourceDate} は当日ではないためスキップしました。");

            return self::SUCCESS;
        }

        $auto->updateReference($metal, 'apre', $result['price']);

        $note = '参照値のみ更新（この金属は手入力を使う設定）';
        if ($metal->price_source === 'apre') {
            try {
                $auto->saveAutoDraft($metal, "アプレ相場の自動取得（{$sourceDate}）");
                $note = '参照値を更新＋下書きを再算出';
            } catch (HttpException|ValidationException $e) {
                $note = '参照値のみ更新（下書き再算出できず：'.$this->reason($e).'）';
            }
        }

        PriceFetchLog::query()->create([
            'source' => 'apre', 'metal_id' => $metal->getKey(), 'status' => 'success', 'source_date' => $sourceDate,
            'purchase_price' => $result['price'],
            'message' => $note,
        ]);
        $this->info("{$metal->name}：買取 {$result['price']} 円 ／ {$note}");

        return self::SUCCESS;
    }

    private function reason(HttpException|ValidationException $e): string
    {
        return $e instanceof HttpException ? $e->getMessage() : implode(' ', collect($e->errors())->flatten()->all());
    }
}
