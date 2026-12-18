<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $client_name
 * @property string|null $company_name
 * @property string|null $role
 * @property string $quote
 * @property int $rating
 * @property bool $is_featured
 * @property bool $is_active
 * @property int $sort_order
 */
#[Fillable([
    'client_name',
    'company_name',
    'role',
    'quote',
    'rating',
    'is_featured',
    'is_active',
    'sort_order',
])]
class Testimonial extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<Testimonial>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order');
    }
}
