<?php

namespace App\Providers;

use App\Models\PoliceCase;
use App\Models\User;
use App\Support\PermissionService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PermissionService::class);
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower((string) $request->input('email')) . '|' . $request->ip();

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            // Key by the pending user, not the session: a fresh session would
            // otherwise reset the counter and allow unlimited code guessing.
            $key = $request->session()->get('two_factor.user_id') ?? $request->ip();

            return Limit::perMinute(6)->by('two-factor|' . $key);
        });

        foreach (array_keys(config('permissions.permissions', [])) as $permission) {
            Gate::define($permission, function (User $user) use ($permission) {
                return $user->hasPermission($permission);
            });
        }

        Gate::define('view-case', function (User $user, PoliceCase $case) {
            if ($user->hasPermission('view-all-cases')) {
                return true;
            }

            return $case->assignments()->where('user_id', $user->id)->exists();
        });

        // Recording investigation work requires being on the case team; seeing
        // every case (view-all-cases) is oversight, not participation.
        Gate::define('work-on-case', function (User $user, PoliceCase $case) {
            return $case->assignments()->where('user_id', $user->id)->exists();
        });
    }
}
