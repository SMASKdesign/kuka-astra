<?php

use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\PublicDocumentController;
use App\Http\Middleware\ApplyPublicRobotsPolicy;
use App\Http\Middleware\EnsureAdminIsActive;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [PublicSiteController::class, 'sitemap'])->name('public.sitemap');

Route::prefix('ja')->group(function (): void {
    Route::get('/', [PublicSiteController::class, 'redirectLegacyJapanese'])->defaults('target', '')->name('legacy.ja.home');
    Route::get('/prices', [PublicSiteController::class, 'redirectLegacyJapanese'])->defaults('target', 'prices')->name('legacy.ja.prices');
    Route::get('/items', [PublicSiteController::class, 'redirectLegacyJapanese'])->defaults('target', 'items')->name('legacy.ja.items');
    Route::get('/process', [PublicSiteController::class, 'redirectLegacyJapanese'])->defaults('target', 'process')->name('legacy.ja.process');
    Route::get('/company', [PublicSiteController::class, 'redirectLegacyJapanese'])->defaults('target', 'company')->name('legacy.ja.company');
    Route::get('/news', [PublicSiteController::class, 'redirectLegacyJapanese'])->defaults('target', 'news')->name('legacy.ja.news');
    Route::get('/news/{slug}', [PublicSiteController::class, 'redirectLegacyJapaneseNews'])
        ->where('slug', '[a-z0-9-]+')
        ->name('legacy.ja.news.show');
    Route::get('/contact', [PublicSiteController::class, 'redirectLegacyJapanese'])->defaults('target', 'contact')->name('legacy.ja.contact');
    Route::get('/privacy', [PublicSiteController::class, 'redirectLegacyJapanese'])->defaults('target', 'privacy')->name('legacy.ja.privacy');
    Route::get('/terms', [PublicSiteController::class, 'redirectLegacyJapanese'])->defaults('target', 'terms')->name('legacy.ja.terms');
    Route::get('/documents', [PublicSiteController::class, 'redirectLegacyJapanese'])->defaults('target', 'documents')->name('legacy.ja.documents');
    Route::get('/faq', [PublicSiteController::class, 'redirectLegacyJapanese'])->defaults('target', 'faq')->name('legacy.ja.faq');
    Route::get('/contact/confirm', [PublicSiteController::class, 'redirectLegacyJapanese'])->defaults('target', 'contact/confirm')->name('legacy.ja.contact.confirm');
    Route::get('/contact/complete', [PublicSiteController::class, 'redirectLegacyJapanese'])->defaults('target', 'contact/complete')->name('legacy.ja.contact.complete');
});

Route::middleware(ApplyPublicRobotsPolicy::class)
    ->group(function (): void {
        Route::get('/', [PublicSiteController::class, 'home'])->defaults('locale', 'ja')->name('public.ja.home');
        Route::get('/prices', [PublicSiteController::class, 'prices'])->defaults('locale', 'ja')->name('public.ja.prices');
        Route::get('/items', [PublicSiteController::class, 'items'])->defaults('locale', 'ja')->name('public.ja.items');
        Route::get('/process', [PublicSiteController::class, 'process'])->defaults('locale', 'ja')->name('public.ja.process');
        Route::get('/company', [PublicSiteController::class, 'company'])->defaults('locale', 'ja')->name('public.ja.company');
        Route::get('/news', [PublicSiteController::class, 'news'])->defaults('locale', 'ja')->name('public.ja.news');
        Route::get('/news/{slug}', [PublicSiteController::class, 'newsShow'])
            ->where('slug', '[a-z0-9-]+')
            ->defaults('locale', 'ja')
            ->name('public.ja.news.show');
        Route::get('/contact', [PublicSiteController::class, 'contact'])->defaults('locale', 'ja')->name('public.ja.contact');
        Route::get('/privacy', [PublicSiteController::class, 'privacy'])->defaults('locale', 'ja')->name('public.ja.privacy');
        Route::get('/terms', [PublicSiteController::class, 'terms'])->defaults('locale', 'ja')->name('public.ja.terms');
        Route::get('/documents', [PublicSiteController::class, 'documents'])->defaults('locale', 'ja')->name('public.ja.documents');
        Route::get('/faq', [PublicSiteController::class, 'faq'])->defaults('locale', 'ja')->name('public.ja.faq');
        Route::get('/documents/{document}/file', PublicDocumentController::class)
            ->whereNumber('document')
            ->name('public.ja.documents.file');
        Route::get('/contact/confirm', [PublicSiteController::class, 'contactStep'])->defaults('locale', 'ja')->name('public.ja.contact.confirm');
        Route::get('/contact/complete', [PublicSiteController::class, 'contactStep'])->defaults('locale', 'ja')->name('public.ja.contact.complete');
    });

Route::middleware(ApplyPublicRobotsPolicy::class)
    ->prefix('{locale}')
    ->whereIn('locale', ['en', 'zh', 'ko'])
    ->group(function (): void {
        Route::get('/', [PublicSiteController::class, 'home'])->name('public.home');
        Route::get('/prices', [PublicSiteController::class, 'prices'])->name('public.prices');
        Route::get('/items', [PublicSiteController::class, 'items'])->name('public.items');
        Route::get('/process', [PublicSiteController::class, 'process'])->name('public.process');
        Route::get('/company', [PublicSiteController::class, 'company'])->name('public.company');
        Route::get('/news', [PublicSiteController::class, 'news'])->name('public.news');
        Route::get('/news/{slug}', [PublicSiteController::class, 'newsShow'])
            ->where('slug', '[a-z0-9-]+')
            ->name('public.news.show');
        Route::get('/contact', [PublicSiteController::class, 'contact'])->name('public.contact');
        Route::get('/contact/confirm', [PublicSiteController::class, 'contactStep'])->name('public.contact.confirm');
        Route::get('/contact/complete', [PublicSiteController::class, 'contactStep'])->name('public.contact.complete');
    });

Route::get('/admin/notices/{notice}/preview', [PublicSiteController::class, 'newsPreview'])
    ->middleware(['auth', EnsureAdminIsActive::class, 'permission:news.manage', ApplyPublicRobotsPolicy::class])
    ->name('admin.notices.preview');

Route::get('/admin/signage', [\App\Http\Controllers\SignagePriceController::class, 'page'])
    ->middleware(['auth', EnsureAdminIsActive::class, 'permission:prices.view'])
    ->name('admin.signage');

Route::middleware(['auth', EnsureAdminIsActive::class, 'permission:prices.view'])
    ->prefix('signage')->group(function (): void {
        Route::get('/prices', [\App\Http\Controllers\SignagePriceController::class, 'legacy'])->name('signage.prices');
        Route::get('/prices/data', [\App\Http\Controllers\SignagePriceController::class, 'data'])->name('signage.prices.data');
    });

Route::prefix('admin/signage/devices')->middleware(['auth', EnsureAdminIsActive::class, 'permission:prices.view'])->group(function (): void {
    Route::get('/', [\App\Http\Controllers\SignageDeviceController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\SignageDeviceController::class, 'create'])->middleware('throttle:10,1');
    Route::put('/{device}', [\App\Http\Controllers\SignageDeviceController::class, 'save'])->whereUuid('device');
    Route::delete('/{device}', [\App\Http\Controllers\SignageDeviceController::class, 'revoke'])->whereUuid('device');
});
Route::prefix('signage/device')->group(function (): void {
    Route::get('/', [\App\Http\Controllers\SignageDeviceController::class, 'page']);
    Route::post('/pair', [\App\Http\Controllers\SignageDeviceController::class, 'pair'])->middleware('throttle:5,1');
    Route::get('/state', [\App\Http\Controllers\SignageDeviceController::class, 'state'])->middleware('throttle:60,1');
    Route::get('/prices', [\App\Http\Controllers\SignageDeviceController::class, 'prices'])->middleware('throttle:30,1');
});

Route::view('/admin/{path?}', 'admin.app')
    ->where('path', '.*')
    ->name('admin.app');

Route::fallback([PublicSiteController::class, 'notFound'])->name('public.not-found');
