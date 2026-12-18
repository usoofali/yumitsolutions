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
 * @property string $contract_reference
 * @property int $client_id
 * @property int|null $project_id
 * @property int|null $maintenance_package_id
 * @property string $managed_application
 * @property string $contract_type
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property Carbon $renewal_date
 * @property string $amount
 * @property string $billing_frequency
 * @property string $currency
 * @property string|null $scope_of_support
 * @property string|null $service_level
 * @property string $status
 * @property string|null $notes
 */
#[Fillable([
    'contract_reference',
    'client_id',
    'project_id',
    'maintenance_package_id',
    'managed_application',
    'contract_type',
    'start_date',
    'end_date',
    'renewal_date',
    'amount',
    'billing_frequency',
    'currency',
    'scope_of_support',
    'service_level',
    'status',
    'notes',
])]
class MaintenanceContract extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'renewal_date' => 'date',
            'amount' => 'decimal:2',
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
     * @return BelongsTo<MaintenancePackage, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(MaintenancePackage::class, 'maintenance_package_id');
    }

    /**
     * @return HasMany<SupportTicket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class)->latest();
    }
}
