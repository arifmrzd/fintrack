<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared policy for every user-owned model (transactions, categories, budgets, savings goals):
 * a record can only be seen or changed by the user it belongs to.
 */
class OwnerPolicy
{
    public function view(User $user, Model $model): bool
    {
        return (int) $model->user_id === (int) $user->id;
    }

    public function update(User $user, Model $model): bool
    {
        return (int) $model->user_id === (int) $user->id;
    }

    public function delete(User $user, Model $model): bool
    {
        return (int) $model->user_id === (int) $user->id;
    }
}
