<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use LogicException;

#[Fillable(['reimbursement_claim_item_id', 'original_name', 'disk', 'path', 'mime_type', 'size_bytes', 'checksum', 'uploaded_by'])]
class ReimbursementClaimAttachment extends Model
{
    protected static function booted(): void
    {
        static::creating(function (ReimbursementClaimAttachment $attachment): void {
            $attachment->public_id ??= (string) Str::uuid7();
            if ($attachment->size_bytes < 1) {
                throw new \InvalidArgumentException('Bukti reimburse harus memiliki ukuran positif.');
            }
        });
        static::updating(fn (): never => throw new LogicException('Bukti reimburse bersifat append-only.'));
        static::deleting(fn (): never => throw new LogicException('Bukti reimburse tidak dapat dihapus.'));
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ReimbursementClaimItem::class, 'reimbursement_claim_item_id');
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
