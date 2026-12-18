<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $service_category_id
 * @property string $name
 * @property string $slug
 * @property string|null $short_description
 * @property string|null $description
 * @property array<int, string>|null $business_problems
 * @property array<int, string>|null $benefits
 * @property array<int, string>|null $scope
 * @property string $pricing_method
 * @property string|null $default_price
 * @property string|null $usd_price
 * @property string $currency
 * @property string|null $estimated_duration
 * @property bool $is_featured
 * @property bool $is_active
 * @property int $sort_order
 * @property string|null $internal_notes
 */
#[Fillable([
    'service_category_id',
    'name',
    'slug',
    'short_description',
    'description',
    'business_problems',
    'benefits',
    'scope',
    'pricing_method',
    'default_price',
    'usd_price',
    'currency',
    'estimated_duration',
    'is_featured',
    'is_active',
    'sort_order',
    'internal_notes',
])]
class Service extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_problems' => 'array',
            'benefits' => 'array',
            'scope' => 'array',
            'default_price' => 'decimal:2',
            'usd_price' => 'decimal:2',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ServiceCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    /**
     * @param  Builder<Service>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order');
    }
}
