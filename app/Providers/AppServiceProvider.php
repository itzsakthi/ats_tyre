<?php

namespace App\Providers;

use App\Models\Alert;
use App\Services\DataScopeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('layouts.admin', function ($view) {
            if (! Auth::check()) {
                return;
            }

            $scope = app(DataScopeService::class);
            $query = $scope->scopeByFleet(Alert::query(), Auth::user())->where('is_resolved', false);

            $view->with('headerAlertCount', (clone $query)->count());
            $view->with('headerAlerts', (clone $query)->latest()->take(5)->get());
        });
    }
}
