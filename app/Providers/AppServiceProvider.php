<?php

namespace App\Providers;

use App\Models\Business;
use App\Policies\BusinessPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Policies de la aplicacion.
     *
     * @var array<class-string, class-string>
     */
    protected array $policies = [
        Business::class => BusinessPolicy::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }
}
