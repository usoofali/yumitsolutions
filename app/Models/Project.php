<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $project_code
 * @property int $client_id
 * @property int|null $lead_id
 * @property string $title
 * @property string|null $description
 * @property string|null $scope_of_work
 * @property Carbon|null $start_date
 * @property Carbon|null $expected_completion_date
 * @property Carbon|null $actual_completion_date
 * @property string|null $contract_amount
 * @property string $currency
 * @property int|null $assigned_to
 * @property string $status
 * @property int $progress_percentage
 * @property string|null $internal_notes
 */
#[Fillable([
    'project_code',
    'client_id',
    'lead_id',
    'title',
    'description',
    'scope_of_work',
    'start_date',
    'expected_completion_date',
    'actual_completion_date',
    'contract_amount',
    'currency',
    'assigned_to',
    'status',
    'progress_percentage',
    'internal_notes',
])]
class Project extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'expected_completion_date' => 'date',
            'actual_completion_date' => 'date',
            'contract_amount' => 'decimal:2',
            'progress_percentage' => 'integer',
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
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return HasMany<ProjectMilestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class)->orderBy('due_date');
    }

    /**
     * @return HasMany<ProjectTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class)->latest();
    }

    /**
     * @return MorphMany<Document, $this>
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable')->latest();
    }

    public static function generateProjectCode(): string
    {
        return DB::transaction(function (): string {
            $year = now()->format('Y');
            $prefix = "YUM-PRJ-{$year}-";

            $latest = static::withTrashed()
                ->where('project_code', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('project_code');

            $sequence = $latest !== null
                ? ((int) substr((string) $latest, strlen($prefix))) + 1
                : 1;

            return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
        });
    }
}
