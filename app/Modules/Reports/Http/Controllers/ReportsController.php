<?php

namespace App\Modules\Reports\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Asset\Models\Asset;
use App\Modules\Donation\Models\Donation;
use App\Modules\Event\Models\Event;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Income;
use App\Modules\Member\Models\Member;
use App\Modules\Staff\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Operational and financial reports. Each report builds a column/row set and is
 * rendered as an HTML table or streamed as CSV (?export=csv) via one shared
 * responder, so adding a report is just a query + column map.
 */
class ReportsController extends Controller
{
    public function index()
    {
        return view('reports.index');
    }

    public function members(Request $request)
    {
        $rows = Member::orderBy('name')->get()
            ->map(fn ($m) => [$m->name, $m->phone, $m->membership_no, ucfirst($m->status), optional($m->joined_at)->format('Y-m-d')]);

        return $this->respond($request, 'Member Report', 'members',
            ['Name', 'Phone', 'Member #', 'Status', 'Joined'], $rows);
    }

    public function staff(Request $request)
    {
        $rows = Staff::orderBy('name')->get()
            ->map(fn ($s) => [$s->name, $s->designation, $s->phone, number_format((float) $s->monthly_salary, 2), ucfirst($s->status)]);

        return $this->respond($request, 'Staff Report', 'staff',
            ['Name', 'Designation', 'Phone', 'Monthly Salary', 'Status'], $rows);
    }

    public function donations(Request $request)
    {
        [$from, $to] = $this->range($request);
        $rows = Donation::with(['category', 'member'])
            ->whereBetween('received_at', [$from, $to])->orderBy('received_at')->get()
            ->map(fn ($d) => [$d->received_at->format('Y-m-d'), $d->receipt_no, $d->donorLabel(), $d->category?->name, ucfirst($d->method), number_format((float) $d->amount, 2)]);

        return $this->respond($request, 'Donation Report', 'donations',
            ['Date', 'Receipt #', 'Donor', 'Category', 'Method', 'Amount'], $rows, $from, $to);
    }

    public function incomes(Request $request)
    {
        [$from, $to] = $this->range($request);
        $rows = Income::with('category')->whereBetween('received_at', [$from, $to])->orderBy('received_at')->get()
            ->map(fn ($i) => [$i->received_at->format('Y-m-d'), $i->category?->name, $i->source, ucfirst($i->method), number_format((float) $i->amount, 2)]);

        return $this->respond($request, 'Income Report', 'incomes',
            ['Date', 'Category', 'Source', 'Method', 'Amount'], $rows, $from, $to);
    }

    public function expenses(Request $request)
    {
        [$from, $to] = $this->range($request);
        $rows = Expense::with('category')->whereBetween('spent_at', [$from, $to])->orderBy('spent_at')->get()
            ->map(fn ($e) => [$e->spent_at->format('Y-m-d'), $e->category?->name, $e->payee, ucfirst($e->method), number_format((float) $e->amount, 2)]);

        return $this->respond($request, 'Expense Report', 'expenses',
            ['Date', 'Category', 'Payee', 'Method', 'Amount'], $rows, $from, $to);
    }

    public function events(Request $request)
    {
        $rows = Event::withCount('registrations')->orderByDesc('starts_at')->get()
            ->map(fn ($e) => [$e->starts_at->format('Y-m-d H:i'), $e->title, ucfirst($e->type), $e->registrations_count, ucfirst($e->status)]);

        return $this->respond($request, 'Event Report', 'events',
            ['When', 'Title', 'Type', 'Registered', 'Status'], $rows);
    }

    public function assets(Request $request)
    {
        $rows = Asset::orderBy('name')->get()
            ->map(fn ($a) => [$a->name, ucwords(str_replace('_', ' ', $a->category)), $a->location, ucwords(str_replace('_', ' ', $a->status)), optional($a->warranty_until)->format('Y-m-d'), number_format($a->totalCost(), 2)]);

        return $this->respond($request, 'Asset Report', 'assets',
            ['Asset', 'Category', 'Location', 'Status', 'Warranty', 'Lifetime Cost'], $rows);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    protected function range(Request $request): array
    {
        $from = $request->date('from') ?? now()->startOfYear();
        $to = $request->date('to') ?? now();

        return [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()];
    }

    protected function respond(Request $request, string $title, string $key, array $columns, $rows, ?Carbon $from = null, ?Carbon $to = null)
    {
        $rows = collect($rows)->map(fn ($r) => array_values((array) $r))->all();

        if ($request->string('export')->toString() === 'csv') {
            return $this->csv("{$key}-report.csv", $columns, $rows);
        }

        return view('reports.show', compact('title', 'key', 'columns', 'rows', 'from', 'to'));
    }

    protected function csv(string $filename, array $columns, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($columns, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $columns);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
