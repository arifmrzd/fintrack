<?php

namespace App\Http\Middleware;

use App\Services\RecurringService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Records recurring transactions that came due, once per day per session, before
 * any page is built. No cron job needed, so it works on any hosting.
 */
class ApplyRecurringTransactions
{
    public function __construct(private RecurringService $recurring) {}

    public function handle(Request $request, Closure $next): Response
    {
        $today = today()->toDateString();

        if ($request->user() && $request->session()->get('recurring_checked_on') !== $today) {
            try {
                if ($this->recurring->runDue($request->user()) < RecurringService::MAX_PER_RUN) {
                    $request->session()->put('recurring_checked_on', $today);
                }
            } catch (Throwable $e) {
                report($e); // never block the app; the next request tries again
            }
        }

        return $next($request);
    }
}
