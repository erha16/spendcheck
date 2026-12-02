<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

#[Fillable(['reimbursement_claim_id', 'revision_number', 'status', 'submission_key', 'notes', 'review_reason', 'submitted_by', 'submitted_at', 'reviewed_by', 'reviewed_at'])]
class ReimbursementClaimSubmission extends Model
{
    protected static function booted(): void
    {
        static::updating(function (ReimbursementClaimSubmission $submission): void {
            if ($submission->getOriginal('status') !== ReimbursementClaimStatus::Submitted->value
                || ! in_array($submission->status, [ReimbursementClaimStatus::Approved->value, ReimbursementClaimStatus::RevisionRequested->value, ReimbursementClaimStatus::Rejected->value], true)) {
                throw new LogicException('Riwayat pengajuan reimburse hanya dapat diputuskan satu kali.');
            }
        });
        static::deleting(fn (): never => throw new LogicException('Riwayat pengajuan reimburse tidak dapat dihapus.'));
    }

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(ReimbursementClaim::class, 'reimbursement_claim_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReimbursementClaimItem::class);
    }
}
