<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Resources\StudentFeeResource;
use App\Modules\Education\Models\Payment;
use App\Modules\Education\Models\StudentFee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class FeeReportApiController extends ApiController
{
    /** GET /fees/reports/collection?from=&to= — money collected in a window. */
    public function collection(Request $request): JsonResponse
    {
        $from = $request->input('from') ? Carbon::parse($request->input('from'))->toDateString() : now()->startOfMonth()->toDateString();
        $to = $request->input('to') ? Carbon::parse($request->input('to'))->toDateString() : now()->toDateString();

        $payments = Payment::whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to)->get();

        $byMethod = $payments->groupBy('method')->map(fn ($g) => [
            'count' => $g->count(),
            'total' => round((float) $g->sum('amount'), 2),
        ]);

        return $this->respondOk([
            'from'         => $from,
            'to'           => $to,
            'total'        => round((float) $payments->sum('amount'), 2),
            'count'        => $payments->count(),
            'by_method'    => $byMethod,
        ], 'Collection summary.');
    }

    /** GET /fees/reports/due — outstanding fees (pending/partial with a balance). */
    public function due(Request $request): JsonResponse
    {
        $fees = StudentFee::query()
            ->with('student')
            ->whereIn('status', [StudentFee::STATUS_PENDING, StudentFee::STATUS_PARTIAL])
            ->when($request->input('student_id'), fn ($q, $id) => $q->where('student_id', $id))
            ->get()
            ->filter(fn ($f) => $f->balance() > 0)
            ->values();

        return $this->respondOk([
            'total_due' => round($fees->sum(fn ($f) => $f->balance()), 2),
            'count'     => $fees->count(),
            'fees'      => StudentFeeResource::collection($fees),
        ], 'Outstanding fees report.');
    }

    /** GET /fees/reports/paid — fully-paid fees. */
    public function paid(Request $request): JsonResponse
    {
        $fees = StudentFee::query()
            ->with('student')
            ->where('status', StudentFee::STATUS_PAID)
            ->when($request->input('period'), fn ($q, $p) => $q->where('period', $p))
            ->latest()
            ->paginate((int) $request->integer('per_page', 20));

        return $this->respondPaginated($fees, StudentFeeResource::collection($fees), 'Paid fees report.');
    }
}
