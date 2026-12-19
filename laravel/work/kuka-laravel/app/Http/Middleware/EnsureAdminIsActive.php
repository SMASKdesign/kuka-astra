<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * 停止済み（is_active = false）の管理者を、停止前に開いたセッションごと締め出す。
 * ログイン時の確認だけでは、停止後もログアウトするまで操作を続けられてしまうため。
 */
class EnsureAdminIsActive
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user !== null && ! $user->is_active) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            abort(Response::HTTP_UNAUTHORIZED, 'このアカウントは停止されています。');
        }

        return $next($request);
    }
}
