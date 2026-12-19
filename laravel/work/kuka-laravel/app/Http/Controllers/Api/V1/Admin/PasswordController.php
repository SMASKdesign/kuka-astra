<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Admin\LoginRevoker;
use App\Support\Audit\AuditLogger;
use App\Support\PasswordRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * ログイン中の管理者が自分のパスワードを変更する。
 *
 * Fortify の updatePasswords は使わない。あちらは更新後に
 * password_reset_tokens を掃除しにいくが、メール経由の再設定を廃止して
 * テーブルごと削除したため、そのままでは落ちる。
 */
class PasswordController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => PasswordRules::rules(),
        ], [
            'current_password.current_password' => '現在のパスワードが違います。',
        ], [
            'current_password' => '現在のパスワード',
            'password' => '新しいパスワード',
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['password' => Hash::make($request->string('password')->value())])->save();
        // 乗っ取られた端末が残らないよう、いまの画面以外のログインを切る。
        $currentSessionId = $request->hasSession() ? $request->session()->getId() : null;
        LoginRevoker::revoke($user, $currentSessionId);

        $this->audit->record(
            action: 'auth.password_updated',
            actor: $user,
            subject: $user,
            metadata: ['method' => 'authenticated_change'],
        );

        return response()->json(['data' => null, 'message' => 'パスワードを変更しました。']);
    }
}
