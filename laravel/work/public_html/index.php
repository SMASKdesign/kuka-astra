<?php

/*
 |--------------------------------------------------------------------------
 | 公開ディレクトリの入口（サーバー用）
 |--------------------------------------------------------------------------
 |
 | Laravel 本体は公開ディレクトリの外に置く。URL からソースや .env を
 | 読まれないようにするため。サーバー上の構成は次のとおり。
 |
 |   ~/ドメイン名/
 |    ├ kuka-laravel/     ← 本体（app / vendor / .env など）
 |    └ public_html/      ← このファイルが置かれる公開ディレクトリ
 |
 | 手元の public/index.php は「本体が1つ上」の前提なのでそのままでは動かない。
 | このファイルはサーバーの配置に合わせて読み込み先を明示している。
 |
 | ★ $app->usePublicPath(__DIR__) を消さないこと。
 |   これが無いと Vite の manifest を kuka-laravel/public/build に探しに行き、
 |   全ページが 500 になる（2026-09-01 に実際に発生）。
 |
 */

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// 本体の場所。フォルダ名を変えたときはここも直す。
$base = dirname(__DIR__).'/kuka-laravel';

// メンテナンスモード
if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Composer のオートローダ
require $base.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $base.'/bootstrap/app.php';

// 公開ディレクトリが本体の外にあることを伝える（上の注意書きを参照）
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
