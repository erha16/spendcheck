<?php

namespace App\Http\Requests;

use App\Models\OperationalAdvance;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SubmitAdvanceReturnRequest extends FormRequest
{
    protected $errorBag = 'advanceReturn';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $advance = $this->route('operationalAdvance');

        return $user instanceof User && $advance instanceof OperationalAdvance
            && (int) $advance->responsible_user_id === (int) $user->id
            && $user->can('operational_advances.submit');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'advance_event_key' => ['required', 'uuid'],
            'amount' => ['required', 'numeric', 'string', 'regex:/^\d{1,17}(\.\d{1,2})?$/', 'gt:0'],
            'occurred_at' => ['required', 'date_format:Y-m-d\\TH:i', 'before_or_equal:now'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'advance_event_key.required' => 'Kunci pengajuan pengembalian tidak tersedia. Muat ulang halaman lalu coba lagi.',
            'advance_event_key.uuid' => 'Kunci pengajuan pengembalian tidak valid. Muat ulang halaman lalu coba lagi.',
            'amount.required' => 'Nominal pengembalian wajib diisi.',
            'amount.numeric' => 'Nominal pengembalian harus berupa angka.',
            'amount.regex' => 'Nominal pengembalian harus positif dan maksimal dua angka desimal.',
            'amount.gt' => 'Nominal pengembalian harus lebih dari Rp 0.',
            'occurred_at.required' => 'Tanggal dana diserahkan wajib diisi.',
            'occurred_at.date_format' => 'Tanggal dan waktu penyerahan tidak valid.',
            'occurred_at.before_or_equal' => 'Tanggal penyerahan tidak boleh di masa depan.',
            'notes.max' => 'Catatan maksimal 2000 karakter.',
        ];
    }
}
