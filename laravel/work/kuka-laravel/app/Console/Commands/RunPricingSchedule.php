<?php

namespace App\Console\Commands;

use App\Services\Pricing\PricingUpdater;
use Illuminate\Console\Command;

class RunPricingSchedule extends Command
{
    protected $signature = 'prices:run-schedule {--fetch-only : 公開せず最新の外部価格だけ取得}';
    protected $description = '設定済みの時刻に、確定した式でKUKA基準価格と3区分の価格を公開';

    public function handle(PricingUpdater $updater): int
    {
        $results = $this->option('fetch-only') ? $updater->fetchQuotes() : $updater->runDue();
        foreach ($results as $metal => $result) {
            $this->line($metal.': '.$result['status'].(isset($result['message']) ? ' '.$result['message'] : ''));
        }
        return count(array_filter($results, fn ($r) => $r['status'] === 'failed')) ? self::FAILURE : self::SUCCESS;
    }
}
