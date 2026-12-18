<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $payment_reference
 * @property int $client_id
 * @property string $amount
 * @property string $unallocated_amount
 * @property string $currency
 * @property Carbon $payment_date
 * @property string $payment_method
 * @property string|null $transaction_reference
 * @property string|null $bank_details
 * @property string|null $notes
 * @property int|null $recorded_by
 */
#[Fillable([
    'payment_reference',
    'client_id',
    'amount',
    'unallocated_amount',
    'currency',
    'payment_date',
    'payment_method',
    'transaction_reference',
    'bank_details',
    'notes',
    'recorded_by',
])]
class Payment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'unallocated_amount' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return HasMany<PaymentAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
