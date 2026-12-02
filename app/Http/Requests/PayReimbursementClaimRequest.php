<?php

namespace App\Http\Requests;

use App\Models\ReimbursementClaim;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayReimbursementClaimRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $claim = $this->route('reimbursementClaim');

        return $user instanceof User && $user->hasRole('keuangan_sarpras')
            && $user->can('reimbursements.pay') && $user->can('transactions.post')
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
            'payment_key' => ['required', 'uuid'],
            'amount' => ['required', 'numeric', 'string', 'regex:/^\\d{1,17}(\\.\\d{1,2})?$/', 'gt:0'],
            'occurred_at' => ['required', 'date_format:Y-m-d\\TH:i', 'before_or_equal:now'],
            'cash_account_id' => ['required', 'integer', Rule::exists('cash_accounts', 'id')->where('is_active', true)],
        ];
    }
}
