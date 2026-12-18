<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $reference_number
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $whatsapp_number
 * @property string|null $organization
 * @property int|null $service_id
 * @property string $enquiry_type
 * @property string $description
 * @property string $source
 * @property string $priority
 * @property string $status
 * @property int|null $assigned_to
 * @property Carbon|null $follow_up_date
 * @property string|null $internal_notes
 */
#[Fillable([
    'reference_number',
    'name',
    'email',
    'phone',
    'whatsapp_number',
    'organization',
    'service_id',
    'enquiry_type',
    'description',
    'source',
    'priority',
    'status',
    'assigned_to',
    'follow_up_date',
    'converted_client_id',
    'internal_notes',
])]
class Lead extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'follow_up_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function convertedClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'converted_client_id');
    }

    public static function generateReferenceNumber(): string
    {
        return DB::transaction(function (): string {
            $year = now()->format('Y');
            $prefix = "YUM-LD-{$year}-";

            $latest = static::withTrashed()
                ->where('reference_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('reference_number');

            $sequence = $latest !== null
                ? ((int) substr($latest, strlen($prefix))) + 1
                : 1;

            return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
        });
    }
}
