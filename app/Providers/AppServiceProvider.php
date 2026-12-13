<?php

namespace App\Providers;

use App\Models\Budget;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Policies\OwnerPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        foreach ([Transaction::class, Category::class, Budget::class, SavingsGoal::class, RecurringTransaction::class] as $model) {
            Gate::policy($model, OwnerPolicy::class);
        }

        // Behind HTTPS (APP_URL=https://...), every generated link and redirect uses https too.
        URL::forceHttps(str_starts_with((string) config('app.url'), 'https://'));

        // Surface N+1 queries and silently dropped attributes during development.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
