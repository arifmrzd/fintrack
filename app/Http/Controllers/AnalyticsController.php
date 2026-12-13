<?php

namespace App\Http\Controllers;

use App\Services\FinanceService;
use App\Services\ForecastService;
use App\Services\InsightService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public const RANGES = [6, 12];

    public function __invoke(Request $request, FinanceService $finance, InsightService $insights, ForecastService $forecast): View
    {
        $user = $request->user();
        $input = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'range' => ['nullable', 'integer', 'in:'.implode(',', self::RANGES)],
        ]);

        $month = isset($input['month']) ? Carbon::createFromFormat('!Y-m', $input['month']) : today()->startOfMonth();
        $months = (int) ($input['range'] ?? 6);
        $from = $month->copy()->subMonths($months - 1)->startOfMonth();
        $to = $month->copy()->endOfMonth();

        $monthly = $finance->monthlySeries($user, $month, $months);
        $distribution = $finance->expenseByCategory($user, $from, $to);
        $totalExpense = $monthly->sum('expense');

        // Trend lines for the four biggest categories of the period.
        $byMonth = $finance->monthlyExpenseByCategory($user, $from, $to);
        $trends = $distribution->take(4)->map(fn ($c) => [
            'label' => $c->name,
            'color' => $c->color,
            'data' => $monthly->map(fn ($m) => $byMonth[$m['key']][$c->id] ?? 0)->all(),
        ])->values();

        return view('analytics.index', [
            'month' => $month,
            'months' => $months,
            'ranges' => self::RANGES,
            'monthly' => $monthly,
            'current' => $monthly->last(),
            'previous' => $monthly->get($monthly->count() - 2),
            'distribution' => $distribution,
            'averageExpense' => $months > 0 ? round($totalExpense / $months, 2) : 0,
            'totalExpense' => round($totalExpense, 2),
            'trends' => $trends,
            'insights' => $insights->forMonth($user, $month),
            'forecast' => $forecast->forecast($user),
        ]);
    }
}
