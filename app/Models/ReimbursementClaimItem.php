<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

#[Fillable(['reimbursement_claim_submission_id', 'occurred_at', 'description', 'category_id', 'subcategory_id', 'activity_id', 'vendor_id', 'amount'])]
class ReimbursementClaimItem extends Model
{
    protected static function booted(): void
    {
        static::creating(function (ReimbursementClaimItem $item): void {
            if (! preg_match('/^(?=.*[1-9])\d{1,17}(\.\d{1,2})?$/', (string) $item->amount)) {
                throw new \InvalidArgumentException('Nominal reimburse harus positif.');
            }
        });
        static::updating(fn (): never => throw new LogicException('Rincian pengajuan reimburse bersifat append-only.'));
        static::deleting(fn (): never => throw new LogicException('Rincian pengajuan reimburse tidak dapat dihapus.'));
    }

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'amount' => 'decimal:2'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ReimbursementClaimSubmission::class, 'reimbursement_claim_submission_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ReimbursementClaimAttachment::class);
    }
}
