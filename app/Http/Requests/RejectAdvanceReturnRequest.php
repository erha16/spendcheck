<?php

namespace App\Http\Requests;

use App\Models\OperationalAdvance;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RejectAdvanceReturnRequest extends FormRequest
{
    protected $errorBag = 'advanceReturnReject';

    protected function prepareForValidation(): void
    {
        $transaction = $this->route('transaction');

        if ($transaction instanceof Transaction) {
            $this->errorBag .= '-'.$transaction->public_id;
        }
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $advance = $this->route('operationalAdvance');

        return $user instanceof User && $advance instanceof OperationalAdvance
            && $user->hasRole('keuangan_sarpras')
            && $user->can('operational_advances.return')
            && $user->can('transactions.post')
            && ! $advance->isParticipant($user);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:5', 'max:5000']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan penolakan wajib diisi.',
            'reason.min' => 'Alasan penolakan harus berisi minimal 5 karakter.',
            'reason.max' => 'Alasan penolakan maksimal 5000 karakter.',
        ];
    }
}
