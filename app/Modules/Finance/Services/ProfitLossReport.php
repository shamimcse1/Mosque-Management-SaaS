<?php

namespace App\Modules\Finance\Services;

use App\Modules\Donation\Models\Donation;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Income;
use Illuminate\Support\Carbon;

/**
 * Builds a Profit & Loss statement for the active tenant over a date range.
 *
 * Income is the union of the Finance income ledger AND the Donation module
 * (donations are folded in as a single income line), so the P&L reflects the
 * mosque's true inflows. All queries are tenant-scoped by the global scope.
 */
class ProfitLossReport
{
    /**
     * @return array{
     *   from: Carbon, to: Carbon,
     *   income_lines: array<string,float>, income_total: float,
     *   expense_lines: array<string,float>, expense_total: float,
     *   net: float, currency: string
     * }
     */
    public function build(Carbon $from, Carbon $to): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();

        // --- Income: donations (as one line) + ledger income by category ---
        $incomeLines = [];

        $donationTotal = (float) Donation::query()
            ->whereBetween('received_at', [$from, $to])
            ->sum('amount');

        if ($donationTotal > 0) {
            $incomeLines['Donations'] = $donationTotal;
        }

        Income::query()
            ->with('category')
            ->whereBetween('received_at', [$from, $to])
            ->get()
            ->groupBy(fn ($i) => $i->category?->name ?? 'Uncategorised')
            ->each(function ($rows, $name) use (&$incomeLines) {
                $incomeLines[$name] = ($incomeLines[$name] ?? 0) + (float) $rows->sum('amount');
            });

        // --- Expenses by category ---
        $expenseLines = Expense::query()
            ->with('category')
            ->whereBetween('spent_at', [$from, $to])
            ->get()
            ->groupBy(fn ($e) => $e->category?->name ?? 'Uncategorised')
            ->map(fn ($rows) => (float) $rows->sum('amount'))
            ->toArray();

        arsort($incomeLines);
        arsort($expenseLines);

        $incomeTotal = array_sum($incomeLines);
        $expenseTotal = array_sum($expenseLines);

        return [
            'from'          => $from,
            'to'            => $to,
            'income_lines'  => $incomeLines,
            'income_total'  => $incomeTotal,
            'expense_lines' => $expenseLines,
            'expense_total' => $expenseTotal,
            'net'           => $incomeTotal - $expenseTotal,
            'currency'      => app('tenant.context')->get()?->currency ?? 'BDT',
        ];
    }
}
