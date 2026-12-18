<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $client_code
 * @property string $type
 * @property string $name
 * @property string|null $contact_person
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $whatsapp_number
 * @property string|null $address
 * @property string $country
 * @property string|null $state
 * @property string|null $business_category
 * @property string|null $tax_id
 * @property Carbon|null $registered_at
 * @property string $status
 * @property string|null $internal_notes
 */
#[Fillable([
    'client_code',
    'type',
    'name',
    'contact_person',
    'email',
    'phone',
    'whatsapp_number',
    'address',
    'country',
    'state',
    'business_category',
    'tax_id',
    'registered_at',
    'status',
    'internal_notes',
])]
class Client extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registered_at' => 'date',
        ];
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class)->latest();
    }

    /**
     * @return HasMany<Quotation, $this>
     */
    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class)->latest();
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest();
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('payment_date');
    }

    /**
     * @return HasMany<MaintenanceContract, $this>
     */
    public function maintenanceContracts(): HasMany
    {
        return $this->hasMany(MaintenanceContract::class)->latest();
    }

    /**
     * @return HasMany<SupportTicket, $this>
     */
    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class)->latest();
    }

    /**
     * @return HasMany<SaasSubscription, $this>
     */
    public function saasSubscriptions(): HasMany
    {
        return $this->hasMany(SaasSubscription::class)->latest();
    }

    /**
     * @return HasMany<Communication, $this>
     */
    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class)->latest('communicated_at');
    }

    /**
     * @return MorphMany<Document, $this>
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable')->latest();
    }

    public static function generateClientCode(): string
    {
        return DB::transaction(function (): string {
            $year = now()->format('Y');
            $prefix = "YUM-CLI-{$year}-";

            $latest = static::withTrashed()
                ->where('client_code', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('client_code');

            $sequence = $latest !== null
                ? ((int) substr((string) $latest, strlen($prefix))) + 1
                : 1;

            return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
        });
    }
}
