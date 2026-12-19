/**
 * 画面上の計算プレビュー。サーバーと同じ FLOOR(参考価格 × 係数 + 調整額) を、
 * 誤差の出ない整数演算（BigInt）で再現する。
 * 保存される値はあくまでサーバーの計算結果で、ここは入力中の目安を出すためだけのもの。
 */
const REFERENCE_SCALE = 4;
const COEFFICIENT_SCALE = 6;

function toScaledBigInt(value: string, scale: number): bigint | null {
    const trimmed = value.trim();
    if (!/^[+-]?\d*(\.\d*)?$/.test(trimmed) || ['', '+', '-', '.', '+.', '-.'].includes(trimmed)) return null;

    const negative = trimmed.startsWith('-');
    const [whole, fraction = ''] = trimmed.replace(/^[+-]/, '').split('.');
    if (fraction.length > scale) return null;

    const digits = `${whole || '0'}${fraction.padEnd(scale, '0')}`;

    return BigInt(negative ? `-${digits}` : digits);
}

export function calculatePreview(reference: string, coefficient: string, adjustment: string): number | null {
    const referenceValue = toScaledBigInt(reference, REFERENCE_SCALE);
    const coefficientValue = toScaledBigInt(coefficient, COEFFICIENT_SCALE);
    const adjustmentValue = toScaledBigInt(adjustment, 0);
    if (referenceValue === null || coefficientValue === null || adjustmentValue === null) return null;

    const divisor = 10n ** BigInt(REFERENCE_SCALE + COEFFICIENT_SCALE);
    const total = referenceValue * coefficientValue + adjustmentValue * divisor;
    // BigInt の除算は 0 方向に丸まるので、負のときだけ 1 引いて切り捨てに揃える
    const floored = total < 0n && total % divisor !== 0n ? total / divisor - 1n : total / divisor;

    return Number(floored);
}

export function formatPrice(value: number | null | undefined): string {
    return value === null || value === undefined ? '—' : value.toLocaleString('ja-JP');
}

/** DBの decimal をそのまま出すと 12345.0000 になるので、末尾の 0 を落とす */
export function trimDecimal(value: string | null): string {
    if (value === null) return '';

    return value.includes('.') ? value.replace(/\.?0+$/, '') : value;
}
