<?php

namespace App\Modules\Donation\Models;

use App\Modules\Member\Models\Member;
use App\Modules\Audit\Concerns\LogsActivity;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Donation extends Model
{
    use BelongsToTenant;
    use LogsActivity;

    protected $fillable = [
        'donation_category_id', 'member_id', 'donor_name', 'donor_phone',
        'amount', 'currency', 'method', 'reference', 'receipt_no', 'received_at', 'note',
    ];

    protected $casts = [
        'amount'      => 'decimal:2',
        'received_at' => 'date',
    ];

    public const METHOD_CASH   = 'cash';
    public const METHOD_ONLINE = 'online';

    public static function methods(): array
    {
        return [self::METHOD_CASH, self::METHOD_ONLINE];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DonationCategory::class, 'donation_category_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** Display name for the donor, whether a linked member or a free-text donor. */
    public function donorLabel(): string
    {
        return $this->member?->name ?? $this->donor_name ?? 'Anonymous';
    }
}
