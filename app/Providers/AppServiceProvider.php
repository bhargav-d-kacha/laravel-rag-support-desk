<?php

namespace App\Providers;

use App\Services\TextChunker;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Visitors use a demo workspace instead of an account, so no login routes exist.
        Fortify::ignoreRoutes();

        $this->app->bind(TextChunker::class, fn () => new TextChunker(config('rag.chunk_size'), config('rag.chunk_overlap')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimits();

        DevCommands::artisan('schedule:work', 'scheduler');
    }

    /**
     * Limit the routes that call the paid AI API.
     */
    protected function configureRateLimits(): void
    {
        RateLimiter::for('mcp', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('demo', fn (Request $request) => Limit::perDay(10)->by($request->ip()));
        RateLimiter::for('uploads', fn (Request $request) => Limit::perHour(10)->by($request->user()?->id));
        RateLimiter::for('questions', fn (Request $request) => [
            Limit::perMinute(10)->by('minute:'.$request->user()?->id),
            Limit::perDay(100)->by('day:'.$request->user()?->id),
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );
    }
}
