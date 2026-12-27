<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $invoice_number
 * @property int $client_id
 * @property int|null $project_id
 * @property int|null $quotation_id
 * @property int|null $company_bank_account_id
 * @property Carbon $invoice_date
 * @property Carbon|null $due_date
 * @property string|null $description
 * @property string $currency
 * @property string $subtotal
 * @property string $discount_amount
 * @property string $tax_rate
 * @property string $tax_amount
 * @property string $total_payable
 * @property string $amount_paid
 * @property string $outstanding_balance
 * @property string $status
 * @property string|null $payment_instructions
 * @property string|null $terms_and_conditions
 * @property Carbon|null $issued_at
 * @property int|null $created_by
 */
#[Fillable([
    'invoice_number',
    'client_id',
    'project_id',
    'quotation_id',
    'company_bank_account_id',
    'invoice_date',
    'due_date',
    'description',
    'currency',
    'subtotal',
    'discount_amount',
    'tax_rate',
    'tax_amount',
    'total_payable',
    'amount_paid',
    'outstanding_balance',
    'status',
    'payment_instructions',
    'terms_and_conditions',
    'issued_at',
    'created_by',
])]
class Invoice extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'issued_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_payable' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'outstanding_balance' => 'decimal:2',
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
     * @return BelongsTo<CompanyBankAccount, $this>
     */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyBankAccount::class, 'company_bank_account_id');
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<Quotation, $this>
     */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<PaymentAllocation, $this>
     */
    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /**
     * @return HasMany<CreditNote, $this>
     */
    public function creditNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isMutable(): bool
    {
        return $this->status === 'draft';
    }
}
