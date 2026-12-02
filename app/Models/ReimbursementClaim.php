<?php

namespace App\Models;

use App\Services\ReimbursementClaimNumberGenerator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use LogicException;

#[Fillable(['claimant_user_id', 'status'])]
class ReimbursementClaim extends Model
{
    protected static function booted(): void
    {
        static::creating(function (ReimbursementClaim $claim): void {
            $claim->public_id ??= (string) Str::uuid7();
            $claim->number ??= app(ReimbursementClaimNumberGenerator::class)->next($claim->created_at ?? now());
        });
        static::saving(function (ReimbursementClaim $claim): void {
            $statuses = array_map(fn (ReimbursementClaimStatus $status): string => $status->value, ReimbursementClaimStatus::cases());
            if (! in_array($claim->status, $statuses, true)) {
                throw new \InvalidArgumentException('Status pengajuan reimburse tidak valid.');
            }
        });
        static::deleting(fn (): never => throw new LogicException('Riwayat pengajuan reimburse tidak dapat dihapus.'));
    }

    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimant_user_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ReimbursementClaimSubmission::class);
    }

    public function latestSubmission(): HasOne
    {
        return $this->hasOne(ReimbursementClaimSubmission::class)->latestOfMany('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Transaction::class)->where('type', 'reimburse_pay');
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
