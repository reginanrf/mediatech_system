<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pembatalan SO. Otorisasi (cancel / cancel_override) ditentukan di
 * CancelSalesOrderService karena bergantung pada grace period dari operation_policies.
 * Alasan wajib (prototype: "Alasan pembatalan *", juga di dalam 30 menit).
 */
class CancelSalesOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return ['reason.required' => 'Alasan pembatalan wajib diisi.'];
    }
}
