<?php

namespace App\Domain\Finance;

use App\Models\NumberSequence;
use Illuminate\Support\Facades\DB;

class DocumentNumberGenerator
{
    public function next(string $prefix, ?int $year = null): string
    {
        $targetYear = $year ?? (int) now()->format('Y');

        return DB::transaction(function () use ($prefix, $targetYear): string {
            $sequence = NumberSequence::query()
                ->where('prefix', $prefix)
                ->where('year', $targetYear)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                $sequence = NumberSequence::query()->create([
                    'prefix' => $prefix,
                    'year' => $targetYear,
                    'last_sequence' => 0,
                ]);
            }

            $nextNumber = $sequence->last_sequence + 1;
            $sequence->update(['last_sequence' => $nextNumber]);

            return sprintf('%s-%d-%04d', $prefix, $targetYear, $nextNumber);
        });
    }
}
