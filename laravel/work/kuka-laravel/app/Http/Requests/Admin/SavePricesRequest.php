<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SavePricesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:500'],
            'price_source' => ['required', 'string', 'in:manual,tanaka'],
            // 手入力の参照価格。田中を使う場合も、切り替えたときのために保持する。
            'reference_price' => ['required', 'numeric', 'min:0', 'max:99999999999999'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.display_name' => ['required', 'string', 'max:255'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
            // 係数と調整額は文字列のまま受け取り、サーバー側で10進計算する
            'items.*.coefficient' => ['required', 'numeric', 'min:0', 'max:9999'],
            'items.*.adjustment' => ['required', 'numeric', 'min:-99999999', 'max:99999999'],
            'items.*.is_published' => ['required', 'boolean'],
            'items.*.is_representative' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reason' => '変更理由',
            'price_source' => '参照元',
            'reference_price' => '参考価格（手入力）',
            'items.*.display_name' => '品位の表示名',
            'items.*.coefficient' => '係数',
            'items.*.adjustment' => '調整額',
        ];
    }
}
