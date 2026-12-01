<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Pengguna dan data acuan hanya untuk Super Admin.
        Gate::define('kelola', fn (User $user) => $user->aktif && $user->isSuperAdmin());
    }
}
