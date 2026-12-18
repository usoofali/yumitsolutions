<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $subscription_code
 * @property int $client_id
 * @property int $saas_product_id
 * @property string|null $instance_domain
 * @property string $billing_cycle
 * @property string $currency
 * @property string $setup_fee
 * @property string $subscription_fee
 * @property string $hosting_fee
 * @property string $domain_fee
 * @property string $ssl_fee
 * @property string $maintenance_fee
 * @property Carbon $start_date
 * @property Carbon $current_period_end
 * @property Carbon $next_billing_date
 * @property Carbon|null $domain_expiry_date
 * @property Carbon|null $ssl_expiry_date
 * @property string $status
 * @property string|null $notes
 */
#[Fillable([
    'subscription_code',
    'client_id',
    'saas_product_id',
    'instance_domain',
    'billing_cycle',
    'currency',
    'setup_fee',
    'subscription_fee',
    'hosting_fee',
    'domain_fee',
    'ssl_fee',
    'maintenance_fee',
    'start_date',
    'current_period_end',
    'next_billing_date',
    'domain_expiry_date',
    'ssl_expiry_date',
    'status',
    'notes',
])]
class SaasSubscription extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'setup_fee' => 'decimal:2',
            'subscription_fee' => 'decimal:2',
            'hosting_fee' => 'decimal:2',
            'domain_fee' => 'decimal:2',
            'ssl_fee' => 'decimal:2',
            'maintenance_fee' => 'decimal:2',
            'start_date' => 'date',
            'current_period_end' => 'date',
            'next_billing_date' => 'date',
            'domain_expiry_date' => 'date',
            'ssl_expiry_date' => 'date',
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
     * @return BelongsTo<SaasProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(SaasProduct::class, 'saas_product_id');
    }
}
