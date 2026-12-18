<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ticket_reference
 * @property int $client_id
 * @property int|null $project_id
 * @property int|null $maintenance_contract_id
 * @property string $title
 * @property string $description
 * @property string $channel
 * @property string $priority
 * @property string $status
 * @property int|null $assigned_to
 * @property string|null $resolution_details
 * @property Carbon|null $resolved_at
 * @property int|null $created_by
 */
#[Fillable([
    'ticket_reference',
    'client_id',
    'project_id',
    'maintenance_contract_id',
    'title',
    'description',
    'channel',
    'priority',
    'status',
    'assigned_to',
    'resolution_details',
    'resolved_at',
    'created_by',
])]
class SupportTicket extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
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
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<MaintenanceContract, $this>
     */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(MaintenanceContract::class, 'maintenance_contract_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return HasMany<SupportActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(SupportActivity::class)->latest();
    }
}
