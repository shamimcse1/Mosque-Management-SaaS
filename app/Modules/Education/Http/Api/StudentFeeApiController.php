<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Requests\AssignFeeRequest;
use App\Modules\Education\Http\Api\Requests\BulkAssignFeeRequest;
use App\Modules\Education\Http\Api\Requests\RecordPaymentRequest;
use App\Modules\Education\Http\Api\Resources\PaymentResource;
use App\Modules\Education\Http\Api\Resources\StudentFeeResource;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Payment;
use App\Modules\Education\Models\Student;
use App\Modules\Education\Models\StudentFee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentFeeApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $fees = StudentFee::query()
            ->with('student')
            ->when($request->input('student_id'), fn ($q, $id) => $q->where('student_id', $id))
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('period'), fn ($q, $p) => $q->where('period', $p))
            ->latest()
            ->paginate((int) $request->integer('per_page', 15));

        return $this->respondPaginated($fees, StudentFeeResource::collection($fees), 'Student fees retrieved.');
    }

    /** POST /student-fees — charge a fee to one student. */
    public function store(AssignFeeRequest $request): JsonResponse
    {
        $fee = StudentFee::create($request->validated() + ['status' => StudentFee::STATUS_PENDING]);

        return $this->respondCreated(new StudentFeeResource($fee), 'Fee assigned to student.');
    }

    /** POST /student-fees/bulk — charge a fee to every active student in a class. */
    public function bulkAssign(BulkAssignFeeRequest $request): JsonResponse
    {
        $data = $request->validated();

        $students = Student::where('education_class_id', $data['education_class_id'])
            ->where('status', 'active')
            ->pluck('id');

        foreach ($students as $studentId) {
            StudentFee::create([
                'student_id'      => $studentId,
                'fee_category_id' => $data['fee_category_id'] ?? null,
                'title'           => $data['title'],
                'amount'          => $data['amount'],
                'due_date'        => $data['due_date'] ?? null,
                'period'          => $data['period'] ?? null,
                'status'          => StudentFee::STATUS_PENDING,
            ]);
        }

        return $this->respondCreated(['assigned' => $students->count()], "Fee assigned to {$students->count()} students.");
    }

    public function show(StudentFee $studentFee): JsonResponse
    {
        $studentFee->load(['student', 'payments']);

        return $this->respondOk(new StudentFeeResource($studentFee), 'Student fee retrieved.');
    }

    public function destroy(StudentFee $studentFee): JsonResponse
    {
        $studentFee->delete();

        return $this->respondNoContent('Student fee deleted.');
    }

    /** POST /student-fees/{studentFee}/waive */
    public function waive(StudentFee $studentFee): JsonResponse
    {
        $studentFee->update(['status' => StudentFee::STATUS_WAIVED]);

        return $this->respondOk(new StudentFeeResource($studentFee), 'Fee waived.');
    }

    /** POST /student-fees/{studentFee}/payments — record a payment + return a receipt. */
    public function pay(RecordPaymentRequest $request, StudentFee $studentFee): JsonResponse
    {
        if ($studentFee->status === StudentFee::STATUS_WAIVED) {
            return $this->respondError('This fee has been waived.', null, 422);
        }

        $amount = round((float) $request->input('amount'), 2);
        if ($amount > $studentFee->balance() + 0.001) {
            return $this->respondError('Payment exceeds the outstanding balance.', [
                'balance' => round($studentFee->balance(), 2),
            ], 422);
        }

        $payment = $studentFee->payments()->create([
            'amount'      => $amount,
            'method'      => $request->input('method', 'cash'),
            'reference'   => $request->input('reference'),
            'paid_at'     => $request->input('paid_at', now()->toDateString()),
            'received_by' => $request->user()?->id,
        ]);
        $payment->update([
            'receipt_no' => 'RCP-'.now()->format('Y').'-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT),
        ]);

        $studentFee->recomputeStatus();

        return $this->respondCreated($this->receiptData($payment->fresh(), $studentFee->fresh()), 'Payment recorded.');
    }

    /** GET /student-fees/{studentFee}/payments */
    public function payments(StudentFee $studentFee): JsonResponse
    {
        $payments = $studentFee->payments()->latest('paid_at')->latest('id')->get();

        return $this->respondOk(PaymentResource::collection($payments), 'Payment history retrieved.');
    }

    /** GET /payments/{payment}/receipt */
    public function receipt(Payment $payment): JsonResponse
    {
        $fee = $payment->studentFee()->with('student')->first();

        return $this->respondOk($this->receiptData($payment, $fee), 'Receipt generated.');
    }

    protected function receiptData(Payment $payment, StudentFee $fee): array
    {
        $student = $fee->relationLoaded('student') ? $fee->student : $fee->student()->first();

        return [
            'receipt_no' => $payment->receipt_no,
            'paid_at'    => optional($payment->paid_at)->toDateString(),
            'method'     => $payment->method,
            'amount'     => (float) $payment->amount,
            'student'    => ['id' => $student?->id, 'name' => $student?->name, 'registration_no' => $student?->registration_no],
            'fee'        => ['id' => $fee->id, 'title' => $fee->title, 'amount' => (float) $fee->amount],
            'total_paid' => round($fee->paidAmount(), 2),
            'balance'    => round($fee->balance(), 2),
            'status'     => $fee->status,
        ];
    }
}
