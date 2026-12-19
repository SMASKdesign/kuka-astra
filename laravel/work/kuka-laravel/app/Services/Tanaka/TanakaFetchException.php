<?php

namespace App\Services\Tanaka;

use RuntimeException;

/** 田中価格の取得・解析に失敗したとき（ネットワーク／構造変化／解析不能）に投げる。 */
class TanakaFetchException extends RuntimeException {}
