<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SetSecurityHeaders
{
    /**
     * 価格ページの印刷ボタン（prices.blade.php の onclick="window.print()"）を CSP で許可するハッシュ。
     * ボタンの onclick の中身を変えたときは、ここも計算し直す。
     */
    private const PRINT_HANDLER_HASH = "'sha256-MguIPR6qNR8D3B+eAlK+bIRTZe8t3wkOY4B/56Me9FU='";

    public function handle(Request $request, Closure $next): Response
    {
        // Vite のタグとレイアウトのインラインスクリプトに同じ nonce を付けるため、ビューより先に発行する。
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // HTTPS で届いたときだけ付ける。サブドメイン（signature. など）は対象にしない。
        $hstsMaxAge = (int) config('security.hsts_max_age');
        if ($request->isSecure() && $hstsMaxAge > 0) {
            $response->headers->set('Strict-Transport-Security', 'max-age='.$hstsMaxAge);
        }

        // 最初は Report-Only で出し、ブラウザのコンソールに違反が出ないことを確かめてから本番適用に切り替える
        // （SECURITY_CSP_ENFORCE=true）。style 属性を多用しているので style-src は 'unsafe-inline' を残す。
        $policy = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' 'unsafe-hashes' ".self::PRINT_HANDLER_HASH,
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            "connect-src 'self'",
            "frame-src 'self' https://www.google.com",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ]);
        $response->headers->set(
            config('security.csp_enforce') ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only',
            $policy,
        );

        return $response;
    }
}
