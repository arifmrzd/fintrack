<?php

namespace App\Enums;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

enum Frequency: string
{
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** "Monthly on day 25", "Weekly on Monday", "Yearly on 25 Dec". */
    public function describe(CarbonInterface $anchor): string
    {
        return match ($this) {
            self::Weekly => 'Weekly on '.$anchor->format('l'),
            self::Monthly => 'Monthly on day '.$anchor->day,
            self::Yearly => 'Yearly on '.$anchor->format('j M'),
        };
    }

    /**
     * The occurrence after $date. Monthly and yearly keep the anchor's day, moved to
     * the last day of shorter months (31 Jan → 28 Feb → 31 Mar), so it never drifts.
     */
    public function after(CarbonInterface $date, CarbonInterface $anchor): Carbon
    {
        $date = Carbon::parse($date->toDateString());

        $month = match ($this) {
            self::Weekly => null,
            self::Monthly => $date->startOfMonth()->addMonthNoOverflow(),
            self::Yearly => Carbon::create($date->year + 1, $anchor->month, 1),
        };

        return $month === null ? $date->addWeek() : $month->day(min($anchor->day, $month->daysInMonth));
    }
}
