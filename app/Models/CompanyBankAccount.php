<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string|null $label
 * @property string $bank_name
 * @property string $account_name
 * @property string $account_number
 * @property string|null $account_type
 * @property string $currency
 * @property string|null $routing_number
 * @property string|null $wire_routing_number
 * @property string|null $sort_code
 * @property string|null $swift_code
 * @property string|null $bank_address
 * @property string|null $instructions
 * @property bool $is_default
 * @property bool $is_active
 */
#[Fillable([
    'label',
    'bank_name',
    'account_name',
    'account_number',
    'account_type',
    'currency',
    'routing_number',
    'wire_routing_number',
    'sort_code',
    'swift_code',
    'bank_address',
    'instructions',
    'is_default',
    'is_active',
])]
class CompanyBankAccount extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function defaultForCurrency(string $currency): ?self
    {
        return static::query()
            ->active()
            ->where('currency', strtoupper($currency))
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }

    /**
     * Structured lines for emails, PDFs, and WhatsApp sharing.
     *
     * @return list<array{label: string, value: string}>
     */
    public function detailLines(): array
    {
        $lines = [
            ['label' => 'Bank Name', 'value' => $this->bank_name],
            ['label' => 'Account Name', 'value' => $this->account_name],
            ['label' => 'Account Number', 'value' => $this->account_number],
        ];

        if (filled($this->account_type)) {
            $lines[] = ['label' => 'Account Type', 'value' => (string) $this->account_type];
        }

        $lines[] = ['label' => 'Currency', 'value' => $this->currency];

        if (filled($this->routing_number)) {
            $lines[] = ['label' => 'ACH Routing', 'value' => (string) $this->routing_number];
        }

        if (filled($this->wire_routing_number)) {
            $lines[] = ['label' => 'Wire Routing', 'value' => (string) $this->wire_routing_number];
        }

        if (filled($this->sort_code)) {
            $lines[] = ['label' => 'Sort Code', 'value' => (string) $this->sort_code];
        }

        if (filled($this->swift_code)) {
            $lines[] = ['label' => 'SWIFT / BIC', 'value' => (string) $this->swift_code];
        }

        if (filled($this->bank_address)) {
            $lines[] = ['label' => 'Bank Address', 'value' => (string) $this->bank_address];
        }

        if (filled($this->instructions)) {
            $lines[] = ['label' => 'Note', 'value' => (string) $this->instructions];
        }

        return $lines;
    }

    public function formattedText(): string
    {
        $title = filled($this->label) ? "{$this->label} ({$this->currency})" : "{$this->bank_name} ({$this->currency})";
        $lines = [$title];

        foreach ($this->detailLines() as $item) {
            $lines[] = "{$item['label']}: {$item['value']}";
        }

        return implode("\n", $lines);
    }
}
