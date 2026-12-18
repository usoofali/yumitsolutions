<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property array<int, string>|null $features
 * @property string $default_monthly_price
 * @property string $default_annual_price
 * @property string $currency
 * @property int $sla_response_hours
 * @property bool $is_active
 */
#[Fillable([
    'name',
    'slug',
    'description',
    'features',
    'default_monthly_price',
    'default_annual_price',
    'currency',
    'sla_response_hours',
    'is_active',
])]
class MaintenancePackage extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'features' => 'array',
            'default_monthly_price' => 'decimal:2',
            'default_annual_price' => 'decimal:2',
            'sla_response_hours' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
