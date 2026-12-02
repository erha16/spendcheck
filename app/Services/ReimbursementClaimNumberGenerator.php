<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

class ReimbursementClaimNumberGenerator
{
    public function next(DateTimeInterface|string $submittedAt): string
    {
        $period = CarbonImmutable::parse($submittedAt)->format('Ym');

        return DB::transaction(function () use ($period): string {
            $now = now();
            DB::table('reimbursement_claim_number_sequences')->insertOrIgnore([
                'period' => $period, 'last_number' => 0, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $sequence = DB::table('reimbursement_claim_number_sequences')->where('period', $period)->lockForUpdate()->first();
            $next = $sequence->last_number + 1;
            DB::table('reimbursement_claim_number_sequences')->where('id', $sequence->id)->update(['last_number' => $next, 'updated_at' => $now]);

            return sprintf('RMB/%s/%04d', $period, $next);
        });
    }
}
