<?php

namespace App\Http\Requests;

use App\Models\ReimbursementClaim;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CorrectReimbursementPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $claim = $this->route('reimbursementClaim');
        $payment = $this->route('paymentTransaction');

        return $user instanceof User && $user->hasRole('keuangan_sarpras')
            && $user->can('reimbursements.pay') && $user->can('transactions.correct')
            && $claim instanceof ReimbursementClaim && $payment instanceof Transaction
            && (int) $payment->reimbursement_claim_id === (int) $claim->id
            && $payment->type === 'reimburse_pay' && $payment->status === 'posted'
            && ! $payment->replacements()->exists()
            && (int) $claim->claimant_user_id !== (int) $user->id;
    }

    public function rules(): array
    {
        return [
            'payment_key' => ['required', 'uuid'],
            'amount' => ['required', 'numeric', 'string', 'regex:/^\d{1,17}(\.\d{1,2})?$/', 'gt:0'],
            'occurred_at' => ['required', 'date_format:Y-m-d\\TH:i', 'before_or_equal:now'],
            'cash_account_id' => ['required', 'integer', Rule::exists('cash_accounts', 'id')->where('is_active', true)],
            'reason' => ['required', 'string', 'max:5000'],
        ];
    }
}
