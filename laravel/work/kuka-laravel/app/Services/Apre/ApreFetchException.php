<?php

namespace App\Services\Apre;

use RuntimeException;

/** アプレの相場ページの取得・解析に失敗したとき（ネットワーク／構造変化／解析不能）に投げる。 */
class ApreFetchException extends RuntimeException {}
