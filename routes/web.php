<?php

use App\Http\Controllers\ArticlePageController;
use App\Http\Controllers\DownloadPageController;
use App\Http\Controllers\HomePageController;
use App\Http\Controllers\KtaController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\MemberActivationPageController;
use App\Http\Controllers\ProgramPageController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StatistikController;

Route::prefix('select')
    ->name('select.')
    ->middleware('throttle:120,1')
    ->group(function (): void {
        Route::get('cities', [LookupController::class, 'cities'])->name('cities');
        Route::get('colleges', [LookupController::class, 'colleges'])->name('colleges');
        Route::get('districts', [LookupController::class, 'districts'])->name('districts');
        Route::get('villages', [LookupController::class, 'villages'])->name('villages');
        Route::get('villages-search', [LookupController::class, 'villagesSearch'])->name('villages-search');
    });

Route::get('/', [HomePageController::class, 'index'])->name('home.index');

Route::prefix('about')
    ->name('about.')
    ->group(function (): void {
        Route::get('/profil-organisasi', function () {
            return view('front.about.profil-organisasi');
        })->name('profil-organisasi');
        Route::prefix('member-activation')
            ->name('member-activation.')
            ->group(function (): void {
                Route::get('/', [MemberActivationPageController::class, 'index'])
                    ->name('index');
                Route::get('/{member_activation}/media/{media}', [MemberActivationPageController::class, 'showSupportingMedia'])
                    ->middleware(['signed', 'throttle:60,1'])
                    ->name('supporting-media.show');
                Route::delete('/{member_activation}/media/{media}', [MemberActivationPageController::class, 'destroySupportingMedia'])
                    ->middleware(['signed', 'throttle:60,1'])
                    ->name('supporting-media.destroy');
                Route::post('/', [MemberActivationPageController::class, 'store'])
                    ->middleware('throttle:30,1')
                    ->name('store');
                Route::post('/send-verification-email', [MemberActivationPageController::class, 'sendVerificationEmail'])
                    ->middleware('throttle:activation-otp-send')
                    ->name('send-verification-email');
                Route::post('/verify-email', [MemberActivationPageController::class, 'verifyEmail'])
                    ->middleware('throttle:30,1')
                    ->name('verify-email');
            });
    });

Route::get('/download', [DownloadPageController::class, 'index'])->name('download.index');

Route::prefix('article')
    ->name('article.')
    ->group(function (): void {
        Route::get('/detail/{slug}', [ArticlePageController::class, 'show'])->name('show');
        Route::get('/{categorySlug}', [ArticlePageController::class, 'index'])->name('index');
        // Halaman artikel selalu per kategori; /article diarahkan ke kategori bawaan (sama dengan navbar).
        Route::get('/', fn () => redirect()->route('article.index', 'berita'))->name('all');
    });

Route::get('/kta/{ktaToken}', [KtaController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('kta.show');

Route::prefix('program-unggulan')
    ->name('program-unggulan.')
    ->group(function (): void {
        Route::get('/', [ProgramPageController::class, 'index'])->name('index');
        Route::get('/{slug}', [ProgramPageController::class, 'show'])->name('show');
    });

Route::get('/statistik', [StatistikController::class, 'index'])->name('statistik.index');
Route::get('/statistik/detail', [StatistikController::class, 'detail'])->name('statistik.detail');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
