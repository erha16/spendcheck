<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\ReimbursementClaim;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SubmitReimbursementClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $claim = $this->route('reimbursementClaim');

        if (! $user instanceof User || ! $user->can('reimbursements.submit') || ! $user->hasRole('driver')) {
            return false;
        }

        if ($claim === null) {
            return $user->can('reimbursements.create');
        }

        return $claim instanceof ReimbursementClaim
            && (int) $claim->claimant_user_id === (int) $user->id
            && $claim->status === 'revision_requested';
    }

    public function rules(): array
    {
        return [
            'submission_key' => ['required', 'uuid'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.occurred_at' => ['required', 'date_format:Y-m-d\\TH:i', 'before_or_equal:now'],
            'items.*.description' => ['required', 'string', 'max:1000'],
            'items.*.category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'items.*.subcategory_id' => ['nullable', 'integer', Rule::exists('subcategories', 'id')->where('is_active', true)],
            'items.*.activity_id' => ['nullable', 'integer', Rule::exists('activities', 'id')->where('is_active', true)],
            'items.*.vendor_id' => ['nullable', 'integer', Rule::exists('vendors', 'id')->where('is_active', true)],
            'items.*.amount' => ['required', 'numeric', 'string', 'regex:/^\\d{1,17}(\\.\\d{1,2})?$/', 'gt:0'],
            'items.*.attachments' => ['required', 'array', 'min:1', 'max:8'],
            'items.*.attachments.*' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf,heic', 'extensions:jpg,jpeg,png,pdf,heic', 'max:10240'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach ($this->input('items', []) as $index => $item) {
                if (! is_array($item) || ! isset($item['category_id']) || $validator->errors()->has("items.$index.category_id")) {
                    continue;
                }
                $category = Category::query()->withCount([
                    'subcategories' => fn ($query) => $query->where('is_active', true),
                ])->where('is_active', true)->find($item['category_id']);
                if ($category === null) {
                    continue;
                }
                if ($category->subcategories_count > 0 && empty($item['subcategory_id'])) {
                    $validator->errors()->add("items.$index.subcategory_id", 'Subkategori wajib dipilih untuk kategori ini.');
                } elseif (! empty($item['subcategory_id']) && ! $category->subcategories()->whereKey($item['subcategory_id'])->where('is_active', true)->exists()) {
                    $validator->errors()->add("items.$index.subcategory_id", 'Subkategori harus aktif dan sesuai kategori.');
                }
            }
        }];
    }
}
