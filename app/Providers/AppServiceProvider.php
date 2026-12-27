<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Banner;
use App\Policies\ArticlePolicy;
use App\Support\VerifiedActivationEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::policy(Article::class, ArticlePolicy::class);

        // Peran Administrator melewati semua pengecekan permission (middleware Spatie & @can).
        Gate::before(function ($user, string $ability) {
            if ($user === null) {
                return null;
            }

            return $user->hasRole('Administrator') ? true : null;
        });

        $this->configureRateLimiters();

        // Data dari pemohon (mis. nama) tidak boleh menjadi tautan Markdown di email resmi.
        Markdown::withSecuredEncoding();

        // Popup banner di semua halaman publik; `?banner=<slug>` menjadikan banner itu slide pertama
        // dan memaksa popup tampil walau sudah ditutup di sesi ini.
        View::composer('front.layouts.partials.banner-popup', function ($view): void {
            $banners = Banner::query()->active()->with('media')->get();

            $slug = request()->query('banner');
            $forced = is_string($slug) ? $banners->firstWhere('slug', $slug) : null;

            if ($forced !== null) {
                $banners = $banners->reject(fn (Banner $banner) => $banner->is($forced))
                    ->prepend($forced)
                    ->values();
            }

            $view->with([
                'banners' => $banners,
                'bannerForced' => $forced !== null,
            ]);
        });
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('admin-login', function (Request $request): array {
            $response = fn () => redirect()->route('admin.auth.login')
                ->with('error', 'Terlalu banyak percobaan masuk. Coba lagi dalam satu menit.');
            $email = VerifiedActivationEmail::normalize($request->input('email'));

            return [
                Limit::perMinute(5)->by('login:'.$email.'|'.$request->ip())->response($response),
                Limit::perMinute(30)->by('login-ip:'.$request->ip())->response($response),
            ];
        });

        // Batas per email mencegah spam ke satu alamat; batas per IP longgar karena satu kampus bisa berbagi IP.
        RateLimiter::for('activation-otp-send', function (Request $request): array {
            $response = fn () => response()->json([
                'success' => false,
                'message' => 'Terlalu banyak permintaan OTP. Silakan coba lagi nanti.',
            ], 429);
            $email = VerifiedActivationEmail::normalize($request->input('email'));

            return [
                Limit::perMinutes(15, 5)->by('otp-15m:'.$email)->response($response),
                Limit::perDay(20)->by('otp-day:'.$email)->response($response),
                Limit::perHour(100)->by('otp-ip:'.$request->ip())->response($response),
            ];
        });
    }
}
