<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/**
 * 管理画面のパスワード規則。ここが唯一の出所。
 * 8文字以上・大文字と小文字を両方含む（代表決定 2026-08-27）。
 */
class PasswordRules
{
    public const DESCRIPTION = '8文字以上で、大文字と小文字を両方含めてください。';

    /**
     * @return array<int, mixed>
     */
    public static function rules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', Password::min(8)->mixedCase(), 'confirmed'];
    }
}
