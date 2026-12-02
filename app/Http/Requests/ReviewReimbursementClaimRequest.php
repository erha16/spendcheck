<?php

namespace App\Http\Requests;

use App\Models\ReimbursementClaim;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewReimbursementClaimRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $claim = $this->route('reimbursementClaim');

        return $user instanceof User && $user->hasRole('keuangan_sarpras') && $user->can('reimbursements.review')
            && $claim instanceof ReimbursementClaim && (int) $claim->claimant_user_id !== (int) $user->id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['approved', 'revision_requested', 'rejected'])],
            'reason' => ['nullable', 'string', 'max:5000', Rule::requiredIf(fn (): bool => $this->input('decision') !== 'approved')],
        ];
    }
}
