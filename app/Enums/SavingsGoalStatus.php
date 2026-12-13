<?php

namespace App\Enums;

enum SavingsGoalStatus: string
{
    case Active = 'active';
    case Completed = 'completed';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
