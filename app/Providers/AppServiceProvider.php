<?php

namespace App\Providers;

use App\Contracts\AiProviderInterface;
use App\Models\Student;
use App\Policies\StudentChatbotPolicy;
use App\Services\Ai\OpenAiCompatibleProvider;
use App\Services\ReferenceDataCache;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewContract;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(ReferenceDataCache::class);
        $this->app->bind(AiProviderInterface::class, OpenAiCompatibleProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('database.default') === 'sqlite') {
            try {
                DB::connection('sqlite')->getPdo()->exec('
                    PRAGMA journal_mode = WAL;
                    PRAGMA synchronous = NORMAL;
                    PRAGMA mmap_size = 268435456;
                    PRAGMA cache_size = -32000;
                    PRAGMA temp_store = MEMORY;
                ');
            } catch (\Throwable) {
                // Ignore if not supported in testing/in-memory
            }
        }

        if ($this->app->environment('production') || ($this->app->has('request') && $this->app->make('request')->header('x-forwarded-proto') === 'https')) {
            URL::forceScheme('https');
        }

        ReferenceDataCache::registerInvalidationHooks();

        Gate::policy(Student::class, StudentChatbotPolicy::class);

        RateLimiter::for('wali-chatbot', function (Request $request) {
            $limit = (int) config('ai.rate_limit_per_minute', 10);

            return Limit::perMinute($limit)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('admin-chatbot', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('ai-chat', function (Request $request) {
            return Limit::perMinute(15)->by($request->user()?->id ?: $request->ip());
        });

        View::composer('layouts.dashboard', function (ViewContract $view): void {
            $data = $view->getData();
            $isAdmin = array_key_exists('isAdmin', $data)
                ? (bool) $data['isAdmin']
                : (bool) auth()->user()?->isAdmin();

            $view->with('isAdmin', $isAdmin);
        });
    }
}
