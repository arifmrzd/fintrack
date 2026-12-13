<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Next-month spending estimate with a 3-month Weighted Moving Average:
 *   Forecast = (1·X1 + 2·X2 + 3·X3) / 6
 * X1 is the oldest and X3 the most recent of the last three complete calendar
 * months; months with no expenses count as 0. A simple statistical estimate,
 * not a prediction model.
 */
class ForecastService
{
    public const WEIGHTS = [1, 2, 3];

    public function __construct(private FinanceService $finance) {}

    /**
     * @return array{
     *     available: bool,
     *     target_month: CarbonInterface,
     *     history: Collection,
     *     amount: ?float,
     *     history_starts: ?CarbonInterface,
     * }
     */
    public function forecast(User $user, ?CarbonInterface $today = null): array
    {
        $today = ($today ?? today())->copy();
        $lastComplete = $today->copy()->startOfMonth()->subMonth();   // X3
        $firstNeeded = $lastComplete->copy()->subMonths(2);           // X1
        $history = $this->finance->monthlySeries($user, $lastComplete, 3);

        $earliest = $user->transactions()->min('transaction_date');
        // Enough history = the user has records going back into the X1 month (or earlier).
        $available = $earliest !== null && Carbon::parse($earliest)->lte($firstNeeded->copy()->endOfMonth());

        return [
            'available' => $available,
            'target_month' => $lastComplete->copy()->addMonth(),
            'history' => $history,
            'amount' => $available ? self::weightedMovingAverage($history->pluck('expense')->all()) : null,
            'history_starts' => $earliest ? Carbon::parse($earliest) : null,
        ];
    }

    /** @param  array{0: float, 1: float, 2: float}  $values  oldest first */
    public static function weightedMovingAverage(array $values): float
    {
        [$x1, $x2, $x3] = array_values($values);

        return round((1 * $x1 + 2 * $x2 + 3 * $x3) / array_sum(self::WEIGHTS), 2);
    }
}
