<?php

use App\Http\Controllers\Api\V1\Admin\AuditLogController;
use App\Http\Controllers\Api\V1\Admin\BusinessDayController;
use App\Http\Controllers\Api\V1\Admin\DocumentController;
use App\Http\Controllers\Api\V1\Admin\FaqController;
use App\Http\Controllers\Api\V1\Admin\InquiryController;
use App\Http\Controllers\Api\V1\Admin\MediaController;
use App\Http\Controllers\Api\V1\Admin\MetalPriceController;
use App\Http\Controllers\Api\V1\Admin\PricingController;
use App\Http\Controllers\Api\V1\Admin\PricingDiagnosticsController;
use App\Http\Controllers\Api\V1\Admin\MetalVisibilityController;
use App\Http\Controllers\Api\V1\Admin\NoticeController;
use App\Http\Controllers\Api\V1\Admin\PasswordController;
use App\Http\Controllers\Api\V1\Admin\SessionController;
use App\Http\Controllers\Api\V1\Admin\SettingController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\Public\PublicBusinessDayController;
use App\Http\Controllers\Api\V1\Public\PublicInquiryController;
use App\Http\Controllers\Api\V1\Public\PublicNoticeController;
use App\Http\Controllers\Api\V1\Public\PublicPriceController;
use App\Http\Controllers\Api\V1\Public\PublicSettingController;
use App\Http\Middleware\RequireStatefulPublicInquiry;
use Illuminate\Support\Facades\Route;

// 公開サイト向け。認証不要・ETag付き・IP単位のレート制限。
Route::prefix('v1/public')->group(function (): void {
    Route::get('/prices', PublicPriceController::class)->middleware('throttle:public-read')->name('api.v1.public.prices');
    Route::get('/notices', PublicNoticeController::class)->middleware('throttle:public-read')->name('api.v1.public.notices');
    Route::get('/settings', PublicSettingController::class)->middleware('throttle:public-read')->name('api.v1.public.settings');
    Route::get('/business-days', PublicBusinessDayController::class)->middleware('throttle:public-read')->name('api.v1.public.business-days');
    Route::post('/inquiries', PublicInquiryController::class)
        ->middleware([RequireStatefulPublicInquiry::class, 'throttle:public-inquiries'])
        ->name('api.v1.public.inquiries');
});

Route::prefix('v1/admin')
    ->middleware(['auth:sanctum', \App\Http\Middleware\EnsureAdminIsActive::class])
    ->group(function (): void {
        Route::get('/session', SessionController::class)->name('api.v1.admin.session');
        // 自分のパスワード変更。権限は不要（ログインしていれば誰でも自分のは変えられる）
        Route::put('/password', PasswordController::class)->name('api.v1.admin.password');

        // 価格
        Route::middleware(['permission:prices.edit', 'throttle:6,1'])->post('/pricing/fetch', [\App\Http\Controllers\Api\V1\Admin\PricingController::class, 'fetch']);
        Route::middleware('permission:prices.view')->get('/pricing', [PricingController::class, 'index']);
        Route::middleware('permission:prices.view')->get('/pricing/history', [PricingController::class, 'history']);
        Route::middleware('permission:pricing.diagnostics')->get('/pricing/diagnostics', PricingDiagnosticsController::class);
        Route::middleware('permission:prices.publish')->post('/pricing/publish', [PricingController::class, 'publishSnapshot']);
        Route::middleware('permission:prices.publish')->post('/pricing/republish/{snapshot}', [PricingController::class, 'republish']);
        Route::middleware('permission:prices.publish')->put('/pricing/schedule', [PricingController::class, 'schedule']);
        // Auth/active middleware above and role check in sourceSetting/canManage.
        Route::put('/pricing/source-setting', [PricingController::class, 'sourceSetting']);
        Route::middleware('permission:prices.edit')->put('/pricing/{metal:code}/draft', [PricingController::class, 'draft']);
        Route::middleware('permission:prices.publish')->post('/pricing/{metal:code}/publish', [PricingController::class, 'publish']);
        Route::middleware('permission:prices.view')->get('/metals', [MetalPriceController::class, 'index']);
        // 公開サイトに出す金属と並び順の切り替え（表示だけ。取得は止めない）
        Route::middleware('permission:prices.edit')->put('/metals/visibility', MetalVisibilityController::class);
        Route::middleware('permission:prices.publish')->post('/metals/visibility/publish', [MetalVisibilityController::class, 'publish']);
        Route::middleware('permission:prices.edit')->put('/metals/{metal:code}/draft', [MetalPriceController::class, 'draft']);
        Route::middleware('permission:prices.publish')->post('/metals/{metal:code}/publish', [MetalPriceController::class, 'publish']);

        // お知らせ
        Route::middleware('permission:news.manage')->group(function (): void {
            Route::get('/notices', [NoticeController::class, 'index']);
            Route::post('/notices', [NoticeController::class, 'store']);
            Route::put('/notices/{notice}', [NoticeController::class, 'update']);
            Route::post('/notices/{notice}/publish', [NoticeController::class, 'publish']);
            Route::post('/notices/{notice}/unpublish', [NoticeController::class, 'unpublish']);
            Route::post('/notices/{noticeId}/restore', [NoticeController::class, 'restore'])->whereNumber('noticeId');
            Route::delete('/notices/{notice}', [NoticeController::class, 'destroy']);
        });

        // 営業カレンダー
        Route::middleware('permission:calendar.manage')->group(function (): void {
            Route::get('/business-days', [BusinessDayController::class, 'index']);
            Route::put('/business-days/weekly', [BusinessDayController::class, 'updateWeekly']);
            Route::put('/business-days/{date}', [BusinessDayController::class, 'upsert'])->where('date', '\d{4}-\d{2}-\d{2}');
        });

        // お問い合わせ
        Route::middleware('permission:inquiries.view')->get('/inquiries', [InquiryController::class, 'index']);
        Route::middleware('permission:inquiries.manage')->group(function (): void {
            Route::put('/inquiries/{inquiry}', [InquiryController::class, 'update']);
            Route::delete('/inquiries/{inquiry}', [InquiryController::class, 'destroy']);
        });

        // 公開文書・メディア
        Route::middleware('permission:documents.manage')->group(function (): void {
            Route::get('/documents', [DocumentController::class, 'index']);
            Route::post('/documents', [DocumentController::class, 'store']);
            Route::put('/documents/{document}', [DocumentController::class, 'update']);
            Route::post('/documents/{document}/versions', [DocumentController::class, 'addVersion']);
            Route::get('/documents/{document}/versions/{version}/file', [DocumentController::class, 'versionFile']);
            Route::post('/documents/{document}/publish', [DocumentController::class, 'publish']);
            Route::post('/documents/{document}/unpublish', [DocumentController::class, 'unpublish']);
            Route::post('/documents/{document}/archive', [DocumentController::class, 'archive']);
            Route::get('/media', [MediaController::class, 'index']);
            Route::post('/media', [MediaController::class, 'store']);
            Route::put('/media/{media}', [MediaController::class, 'update']);
            Route::delete('/media/{media}', [MediaController::class, 'destroy']);
        });

        // よくある質問。編集と公開版切替を権限上も分離する。
        Route::middleware('permission:faq.manage')->group(function (): void {
            Route::get('/faqs', [FaqController::class, 'index']);
            Route::post('/faqs', [FaqController::class, 'store']);
            Route::put('/faqs/{faq}', [FaqController::class, 'update']);
            Route::get('/faqs/{faq}/preview', [FaqController::class, 'preview']);
            Route::post('/faqs/{faq}/archive-request', [FaqController::class, 'requestArchive']);
        });
        Route::middleware('permission:faq.publish')->group(function (): void {
            Route::post('/faqs/{faq}/publish', [FaqController::class, 'publish']);
            Route::post('/faqs/{faq}/archive', [FaqController::class, 'archive']);
        });

        // サイト設定
        Route::middleware('permission:settings.manage')->group(function (): void {
            Route::get('/settings', [SettingController::class, 'show']);
            Route::put('/settings', [SettingController::class, 'update']);
            Route::post('/settings', [SettingController::class, 'update']);
            Route::post('/settings/test-mail', [SettingController::class, 'testMail'])->middleware('throttle:3,1');
        });

        // 管理者
        Route::middleware('permission:users.manage')->group(function (): void {
            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store']);
            Route::put('/users/{user}', [UserController::class, 'update']);
            Route::delete('/users/{user}', [UserController::class, 'destroy']);
        });

        // 操作履歴
        Route::middleware('permission:audit.view')->get('/audit-logs', [AuditLogController::class, 'index']);
    });
