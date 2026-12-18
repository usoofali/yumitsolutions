<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $author_id
 * @property string $title
 * @property string $slug
 * @property string $category
 * @property array<int, string>|null $tags
 * @property string|null $excerpt
 * @property string $content
 * @property string|null $featured_image
 * @property bool $is_featured
 * @property string $status
 * @property Carbon|null $published_at
 * @property string|null $meta_title
 * @property string|null $meta_description
 */
#[Fillable([
    'author_id',
    'title',
    'slug',
    'category',
    'tags',
    'excerpt',
    'content',
    'featured_image',
    'is_featured',
    'status',
    'published_at',
    'meta_title',
    'meta_description',
])]
class BlogPost extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @param  Builder<BlogPost>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where(function (Builder $q): void {
            $q->where('status', 'published')
                ->orWhere(function (Builder $scheduled): void {
                    $scheduled->where('status', 'scheduled')
                        ->where('published_at', '<=', now());
                });
        });
    }
}
