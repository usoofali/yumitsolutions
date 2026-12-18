<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $target_audience
 * @property string|null $description
 * @property array<int, string>|null $features
 * @property array<int, string>|null $supported_billing_cycles
 * @property string $default_setup_fee
 * @property string|null $usd_setup_fee
 * @property string $default_annual_fee
 * @property string|null $usd_annual_fee
 * @property string $default_termly_fee
 * @property string|null $usd_termly_fee
 * @property string $default_quarterly_fee
 * @property string|null $usd_quarterly_fee
 * @property string $default_monthly_fee
 * @property string|null $usd_monthly_fee
 * @property string $default_hosting_fee
 * @property string|null $usd_hosting_fee
 * @property string $default_domain_fee
 * @property string|null $usd_domain_fee
 * @property string $default_ssl_fee
 * @property string|null $usd_ssl_fee
 * @property string $default_maintenance_fee
 * @property string|null $usd_maintenance_fee
 * @property bool $is_active
 * @property bool $is_public
 */
#[Fillable([
    'name',
    'slug',
    'target_audience',
    'description',
    'features',
    'supported_billing_cycles',
    'default_setup_fee',
    'usd_setup_fee',
    'default_annual_fee',
    'usd_annual_fee',
    'default_termly_fee',
    'usd_termly_fee',
    'default_quarterly_fee',
    'usd_quarterly_fee',
    'default_monthly_fee',
    'usd_monthly_fee',
    'default_hosting_fee',
    'usd_hosting_fee',
    'default_domain_fee',
    'usd_domain_fee',
    'default_ssl_fee',
    'usd_ssl_fee',
    'default_maintenance_fee',
    'usd_maintenance_fee',
    'is_active',
    'is_public',
])]
class SaasProduct extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'features' => 'array',
            'supported_billing_cycles' => 'array',
            'default_setup_fee' => 'decimal:2',
            'usd_setup_fee' => 'decimal:2',
            'default_annual_fee' => 'decimal:2',
            'usd_annual_fee' => 'decimal:2',
            'default_termly_fee' => 'decimal:2',
            'usd_termly_fee' => 'decimal:2',
            'default_quarterly_fee' => 'decimal:2',
            'usd_quarterly_fee' => 'decimal:2',
            'default_monthly_fee' => 'decimal:2',
            'usd_monthly_fee' => 'decimal:2',
            'default_hosting_fee' => 'decimal:2',
            'usd_hosting_fee' => 'decimal:2',
            'default_domain_fee' => 'decimal:2',
            'usd_domain_fee' => 'decimal:2',
            'default_ssl_fee' => 'decimal:2',
            'usd_ssl_fee' => 'decimal:2',
            'default_maintenance_fee' => 'decimal:2',
            'usd_maintenance_fee' => 'decimal:2',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    /**
     * @return HasMany<SaasSubscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(SaasSubscription::class)->latest();
    }

    /**
     * @param  Builder<SaasProduct>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<SaasProduct>  $query
     */
    public function scopePubliclyListed(Builder $query): void
    {
        $query->where('is_active', true)->where('is_public', true);
    }
}
