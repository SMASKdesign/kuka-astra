<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 管理画面で有効にした日本時間の更新Slotを毎分確認する。
// サーバー側は「* * * * * php artisan schedule:run」1本で駆動する。
// Sourceを複数回確認し、4金属を一括で公開する。未確認時は次のCronで回復する。
Schedule::command('prices:run-schedule')->everyMinute()->withoutOverlapping(10);
