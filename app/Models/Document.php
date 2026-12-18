<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property string $documentable_type
 * @property int $documentable_id
 * @property int|null $uploaded_by
 * @property string $category
 * @property string $title
 * @property string $file_path
 * @property string $original_name
 * @property string|null $mime_type
 * @property int $file_size
 * @property bool $is_confidential
 */
#[Fillable([
    'documentable_type',
    'documentable_id',
    'uploaded_by',
    'category',
    'title',
    'file_path',
    'original_name',
    'mime_type',
    'file_size',
    'is_confidential',
])]
class Document extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'is_confidential' => 'boolean',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
