<?php

namespace App\Providers;

use App\Models\JobFile;
use App\Models\JobOrder;
use App\Models\TranslationJob;
use App\Models\UploadSession;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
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
        Route::model('job', TranslationJob::class);
        Route::model('file', JobFile::class);
        Route::model('order', JobOrder::class);
        Route::model('upload', UploadSession::class);

        Gate::define('manage-jobs', fn (User $user): bool => $user->managesJobs());
        Gate::define('admin', fn (User $user): bool => $user->isAdmin());

        RateLimiter::for('uploads', fn (Request $request): Limit => Limit::perMinute(600)->by((string) $request->user()?->id));
    }
}
