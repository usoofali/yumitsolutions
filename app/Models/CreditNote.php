<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $credit_note_number
 * @property int $invoice_id
 * @property int $client_id
 * @property string $amount
 * @property string $currency
 * @property string $reason
 * @property Carbon $issued_at
 * @property int|null $created_by
 */
#[Fillable(['credit_note_number', 'invoice_id', 'client_id', 'amount', 'currency', 'reason', 'issued_at', 'created_by'])]
class CreditNote extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'issued_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
