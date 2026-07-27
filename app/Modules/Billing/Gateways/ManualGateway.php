<?php

namespace App\Modules\Billing\Gateways;

use App\Modules\Billing\Models\Invoice;

/**
 * Records an offline payment (cash / bank transfer) that an admin has confirmed.
 * Synchronous and always succeeds — no external calls, so the whole billing
 * lifecycle is exercisable without any gateway credentials.
 */
class ManualGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'manual';
    }

    public function label(): string
    {
        return 'Manual / Bank Transfer';
    }

    public function charge(Invoice $invoice, array $data = []): PaymentResult
    {
        $reference = $data['reference'] ?? 'MANUAL-'.strtoupper(bin2hex(random_bytes(4)));

        return PaymentResult::success($reference, ['recorded_by' => $data['recorded_by'] ?? null]);
    }
}
