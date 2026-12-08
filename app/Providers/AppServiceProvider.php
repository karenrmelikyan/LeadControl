<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(\App\Support\TenantContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Gate::define('company-owner',
            fn (\App\Models\User $user, \App\Models\Company $company) =>
                $company->memberships()->where('user_id', $user->id)
                    ->where('role', \App\Models\CompanyMembership::OWNER)
                    ->where('status', 'active')->exists());
    }
}
