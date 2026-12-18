<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $expense_reference
 * @property int $expense_category_id
 * @property string $description
 * @property string $amount
 * @property string $currency
 * @property Carbon $expense_date
 * @property string $payment_method
 * @property string|null $vendor
 * @property string|null $receipt_path
 * @property string|null $notes
 * @property int|null $recorded_by
 */
#[Fillable([
    'expense_reference',
    'expense_category_id',
    'description',
    'amount',
    'currency',
    'expense_date',
    'payment_method',
    'vendor',
    'receipt_path',
    'notes',
    'recorded_by',
])]
class Expense extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<ExpenseCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
