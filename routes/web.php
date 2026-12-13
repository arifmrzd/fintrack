<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecurringTransactionController;
use App\Http\Controllers\SavingsGoalController;
use App\Http\Controllers\SavingsGoalEntryController;
use App\Http\Controllers\TransactionController;
use App\Http\Middleware\ApplyRecurringTransactions;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware(['auth', 'verified', ApplyRecurringTransactions::class])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');
    Route::resource('transactions', TransactionController::class)->except('show');

    Route::resource('recurring', RecurringTransactionController::class)->except('show');
    Route::patch('/recurring/{recurring}/toggle', [RecurringTransactionController::class, 'toggle'])->name('recurring.toggle');

    Route::resource('categories', CategoryController::class)->except('show');
    Route::post('/budgets/copy', [BudgetController::class, 'copy'])->name('budgets.copy');
    Route::resource('budgets', BudgetController::class)->except('show');

    Route::resource('savings-goals', SavingsGoalController::class)->parameters(['savings-goals' => 'savingsGoal']);
    Route::post('/savings-goals/{savingsGoal}/entries', [SavingsGoalEntryController::class, 'store'])->name('savings-goals.entries.store');

    Route::get('/analytics', AnalyticsController::class)->name('analytics.index');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/balance', [ProfileController::class, 'updateBalance'])->name('profile.balance');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
