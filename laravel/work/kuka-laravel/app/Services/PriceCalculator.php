<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use Illuminate\Validation\ValidationException;

/**
 * 買取参考価格の計算。表示価格は必ずここを通す。
 *
 *   表示価格 = FLOOR(参考価格 × 係数 + 調整額)
 *
 * 端数は常に切り捨て。浮動小数点だと 12345 × 0.9 が 11110.499… になり得るため、
 * 10進固定小数（brick/math）で計算する。
 */
class PriceCalculator
{
    private const MAX = '999999999999999999';

    public function calculate(string $referencePrice, string $coefficient, string $adjustment): string
    {
        try {
            $result = BigDecimal::of($referencePrice)
                ->multipliedBy(BigDecimal::of($coefficient))
                ->plus(BigDecimal::of($adjustment))
                ->toScale(0, RoundingMode::Floor);
        } catch (MathException|\InvalidArgumentException) {
            throw ValidationException::withMessages(['items' => ['価格の計算に使用できない数値です。']]);
        }

        if ($result->isNegative()) {
            throw ValidationException::withMessages(['items' => ['計算結果がマイナスになります。係数と調整額を確認してください。']]);
        }

        if ($result->isGreaterThan(self::MAX)) {
            throw ValidationException::withMessages(['items' => ['計算結果が大きすぎます。']]);
        }

        return (string) $result;
    }
}
