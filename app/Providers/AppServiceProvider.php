<?php

namespace App\Providers;

use App\Models\Budget;
use App\Models\Category;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Policies\OwnerPolicy;
use Illuminate\Database\Eloquent\Model;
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
        foreach ([Transaction::class, Category::class, Budget::class, SavingsGoal::class] as $model) {
            Gate::policy($model, OwnerPolicy::class);
        }

        // Surface N+1 queries and silently dropped attributes during development.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
