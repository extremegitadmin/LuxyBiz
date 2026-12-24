<?php

namespace App\Providers;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Auth\Notifications\ResetPassword;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Live server: the contents of public/ are moved to the project root,
        // so there the public folder IS base_path(). Locally it stays public/.
        if (! is_file(base_path('public/index.php')) && is_file(base_path('index.php'))) {
            $this->app->usePublicPath(base_path());
        }

        // Where the old files were, for "php artisan uploads:move".
        config(['uploads.old_root' => config('filesystems.disks.custom_storage.root')]);

        // Tour images are saved directly inside the public folder.
        config(['filesystems.disks.custom_storage' => [
            'driver'               => 'local',
            'root'                 => public_path(),
            'url'                  => rtrim((string) config('app.url'), '/'),
            'visibility'           => 'public',
            'directory_visibility' => 'public',
            'throw'                => false,
        ]]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // The Super Admin passes every check.
        Gate::before(fn (User $user) => $user->is_super ? true : null);

        // One gate per permission, so @can('users.create') and $user->can('users.create') work everywhere.
        foreach (Permission::allSlugs() as $slug) {
            Gate::define($slug, fn (User $user) => $user->hasPermission($slug));
        }

        ResetPassword::createUrlUsing(function ($user, string $token) {
            return route('admin.password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });
        
    }
}
