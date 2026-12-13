<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class DashboardFilterRequest extends FormRequest
{
    public const PRESETS = [
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'last_3_months' => 'Last 3 months',
        'this_year' => 'This year',
        'custom' => 'Custom range',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::in(array_keys(self::PRESETS))],
            'from' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /** @return array{preset: string, from: Carbon, to: Carbon, label: string} */
    public function range(): array
    {
        $preset = $this->validated('period') ?? 'this_month';
        $today = today();

        [$from, $to] = match ($preset) {
            'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
            'last_3_months' => [$today->copy()->startOfMonth()->subMonths(2), $today->copy()->endOfMonth()],
            'this_year' => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
            'custom' => [Carbon::parse($this->validated('from')), Carbon::parse($this->validated('to'))],
            default => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
        };

        $label = match ($preset) {
            'this_month' => $from->format('F Y'),
            'last_month' => $from->format('F Y'),
            default => format_date($from).' – '.format_date($to),
        };

        return ['preset' => $preset, 'from' => $from->startOfDay(), 'to' => $to->startOfDay(), 'label' => $label];
    }
}
