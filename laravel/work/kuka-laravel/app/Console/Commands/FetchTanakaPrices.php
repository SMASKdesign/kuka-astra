<?php

namespace App\Console\Commands;

use App\Models\Metal;
use App\Models\PriceFetchLog;
use App\Services\Tanaka\AutoPriceService;
use App\Services\Tanaka\TanakaFetchException;
use App\Services\Tanaka\TanakaPriceFetcher;
use App\Services\Tanaka\TanakaPriceParser;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * 田中貴金属の店頭買取価格を取得し、参照値の更新と下書きの再算出まで行う。
 * 公開はしない（公開は prices:auto-publish が、人手で触られていない金属だけ実施する）。
 */
class FetchTanakaPrices extends Command
{
    protected $signature = 'prices:fetch-tanaka';

    protected $description = '田中貴金属サイトから店頭買取価格を取得し、参照値の更新と下書き再算出を行う';

    public function handle(TanakaPriceFetcher $fetcher, TanakaPriceParser $parser, AutoPriceService $auto): int
    {
        try {
            $result = $parser->parse($fetcher->fetch());
        } catch (TanakaFetchException $e) {
            PriceFetchLog::query()->create(['source' => 'tanaka', 'status' => 'failed', 'message' => $e->getMessage()]);
            $this->error('取得失敗：'.$e->getMessage());

            return self::FAILURE;
        }

        $today = now()->timezone('Asia/Tokyo')->toDateString();
        $sourceDate = $result['date']->toDateString();

        if ($sourceDate !== $today) {
            // 休場・未更新のときに古い値を掴まないよう、当日でなければ何もしない（前回値を保持）
            PriceFetchLog::query()->create([
                'source' => 'tanaka', 'status' => 'skipped', 'source_date' => $sourceDate,
                'message' => "田中の掲載日 {$sourceDate} が当日 {$today} ではないためスキップ",
            ]);
            $this->warn("田中の掲載日 {$sourceDate} は当日ではないためスキップしました。");

            return self::SUCCESS;
        }

        foreach (Metal::query()->where('is_active', true)->orderBy('sort_order')->get() as $metal) {
            $data = $result['metals'][$metal->code] ?? null;

            if ($data === null) {
                // パラジウムは田中の相場ページに掲載が無い（正常な該当なし）。それ以外の欠落は構造変化＝失敗。
                $supported = $metal->externalSource() === 'tanaka';
                $message = $supported ? '田中ページに当該金属の行が見つかりません' : '田中サイトに掲載なし（該当なし）';
                PriceFetchLog::query()->create([
                    'source' => 'tanaka', 'metal_id' => $metal->getKey(),
                    'status' => $supported ? 'failed' : 'skipped',
                    'source_date' => $sourceDate, 'message' => $message,
                ]);
                $this->line("{$metal->name}：{$message}");

                continue;
            }

            $auto->updateReference($metal, 'tanaka', $data['purchase']);

            $note = '参照値を更新';
            if ($metal->price_source === 'tanaka') {
                try {
                    $auto->saveAutoDraft($metal, "田中相場の自動取得（{$sourceDate}）");
                    $note = '参照値を更新＋下書きを再算出';
                } catch (HttpException|ValidationException $e) {
                    // 競合など。参照値は残し、下書きの再算出だけ見送る（公開はされない）
                    $note = '参照値のみ更新（下書き再算出できず：'.$this->reason($e).'）';
                }
            } else {
                $note = '参照値のみ更新（この金属は手入力を使う設定）';
            }

            PriceFetchLog::query()->create([
                'source' => 'tanaka', 'metal_id' => $metal->getKey(), 'status' => 'success', 'source_date' => $sourceDate,
                'purchase_price' => $data['purchase'],
                'retail_price' => $data['retail'] !== '' ? $data['retail'] : null,
                'purchase_diff' => $data['purchase_diff'] !== '' ? $data['purchase_diff'] : null,
                'retail_diff' => $data['retail_diff'] !== '' ? $data['retail_diff'] : null,
                'message' => $note,
            ]);
            $this->info("{$metal->name}：買取 {$data['purchase']} 円 ／ {$note}");
        }

        return self::SUCCESS;
    }

    private function reason(HttpException|ValidationException $e): string
    {
        return $e instanceof HttpException ? $e->getMessage() : implode(' ', collect($e->errors())->flatten()->all());
    }
}
