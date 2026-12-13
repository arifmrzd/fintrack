<?php

namespace App\Enums;

enum BudgetStatus: string
{
    case Safe = 'safe';
    case Warning = 'warning';
    case Exceeded = 'exceeded';

    /** Safe < 70%, Warning 70–99%, Exceeded ≥ 100%. */
    public static function fromPercentage(float $percentage): self
    {
        return match (true) {
            $percentage >= 100 => self::Exceeded,
            $percentage >= 70 => self::Warning,
            default => self::Safe,
        };
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
