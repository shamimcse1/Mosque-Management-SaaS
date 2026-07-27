<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Services\ProfitLossReport;
use App\Modules\Tenancy\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class FinanceReportController extends Controller
{
    public function __construct(
        protected ProfitLossReport $report,
        protected TenantContext $context,
    ) {}

    public function profitLoss(Request $request): View
    {
        [$from, $to] = $this->range($request);

        return view('finance.reports.profit_loss', [
            'report' => $this->report->build($from, $to),
            'from'   => $from,
            'to'     => $to,
        ]);
    }

    public function profitLossPdf(Request $request): Response
    {
        [$from, $to] = $this->range($request);

        $pdf = Pdf::loadView('finance.reports.profit_loss_pdf', [
            'report' => $this->report->build($from, $to),
            'tenant' => $this->context->get(),
        ]);

        return $pdf->stream('profit-loss-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d').'.pdf');
    }

    /** @return array{0: Carbon, 1: Carbon} */
    protected function range(Request $request): array
    {
        $from = $request->date('from') ?? now()->startOfYear();
        $to = $request->date('to') ?? now();

        return [Carbon::parse($from), Carbon::parse($to)];
    }
}
