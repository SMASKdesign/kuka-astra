<?php

namespace App\Support\Admin;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * パスワードを変えたとき、ほかの端末に残っているログインを切る。
 *
 * - 「ログイン状態を保持する」のトークンを作り直す（古い保持クッキーでは入れなくなる）。
 * - セッションをデータベースに置いている場合は、そのユーザーのセッション行を消す。
 *   $keepSessionId を渡すと、その1件（いま操作している本人の画面）だけは残す。
 */
final class LoginRevoker
{
    public static function revoke(User $user, ?string $keepSessionId = null): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if (config('session.driver') !== 'database') {
            return;
        }

        $sessions = DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $user->getKey());
        if ($keepSessionId !== null) {
            $sessions->where('id', '!=', $keepSessionId);
        }
        $sessions->delete();
    }
}
