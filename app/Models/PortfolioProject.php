<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $client_name
 * @property bool $is_client_confidential
 * @property string $category
 * @property string|null $summary
 * @property string|null $challenge
 * @property string|null $solution
 * @property array<int, string>|null $technologies
 * @property string|null $featured_image
 * @property array<int, string>|null $gallery
 * @property Carbon|null $completion_date
 * @property string|null $project_url
 * @property bool $is_featured
 * @property string $status
 */
#[Fillable([
    'title',
    'slug',
    'client_name',
    'is_client_confidential',
    'category',
    'summary',
    'challenge',
    'solution',
    'technologies',
    'featured_image',
    'gallery',
    'completion_date',
    'project_url',
    'is_featured',
    'status',
])]
class PortfolioProject extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_client_confidential' => 'boolean',
            'technologies' => 'array',
            'gallery' => 'array',
            'completion_date' => 'date',
            'is_featured' => 'boolean',
        ];
    }

    /**
     * @param  Builder<PortfolioProject>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', 'published');
    }

    public function publicClientName(): string
    {
        if ($this->is_client_confidential || blank($this->client_name)) {
            return 'Confidential Client';
        }

        return $this->client_name;
    }
}
