<?php

namespace App\Domain\CRM;

use App\Models\Client;
use Illuminate\Support\Collection;

class ClientDuplicateDetector
{
    /**
     * Find potential duplicate clients by email, phone, or exact/similar name.
     *
     * @return Collection<int, Client>
     */
    public function findPotentialDuplicates(
        ?string $email = null,
        ?string $phone = null,
        ?string $name = null,
        ?int $ignoreClientId = null,
    ): Collection {
        $email = trim((string) $email);
        $phone = trim((string) $phone);
        $name = trim((string) $name);

        if ($email === '' && $phone === '' && $name === '') {
            return collect();
        }

        return Client::query()
            ->when($ignoreClientId !== null, fn ($q) => $q->where('id', '!=', $ignoreClientId))
            ->where(function ($query) use ($email, $phone, $name): void {
                if ($email !== '') {
                    $query->orWhere('email', $email);
                }
                if ($phone !== '') {
                    $query->orWhere('phone', $phone);
                }
                if ($name !== '') {
                    $query->orWhere('name', $name);
                }
            })
            ->limit(5)
            ->get(['id', 'client_code', 'name', 'email', 'phone', 'status']);
    }
}
