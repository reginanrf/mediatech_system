<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('quotations.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'customer_id')->where('is_active', true)->whereNull('deleted_at')],
            'quotation_date' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:quotation_date'], 'attention' => ['nullable', 'string', 'max:191'],
            'payment_terms' => ['required', 'string', 'max:255'], 'notes' => ['nullable', 'string'],
            'discount_amount' => ['prohibited'], 'tax_rate' => ['prohibited'], 'other_charges' => ['prohibited'],
            // INTEGRATION POINT: QUOTATION REVISION
            // Quotation sumber harus berstatus Rejected dan belum masuk Trash.
            'created_from_quotation_id' => [
                'nullable',
                'integer',
                Rule::exists('quotations', 'quotation_id')
                    ->where('status', 'Rejected')
                    ->whereNull('deleted_at'),
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array'],
            'items.*.source' => ['sometimes', 'required', Rule::in(['catalog', 'manual'])],
            'items.*.product_id' => [
                'bail', 'required_unless:items.*.source,manual', 'prohibited_if:items.*.source,manual',
                'nullable', 'integer', 'distinct', Rule::exists('products', 'product_id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'items.*.kind' => ['required_if:items.*.source,manual', 'prohibited_unless:items.*.source,manual', 'nullable', Rule::in(['Barang', 'Jasa'])],
            'items.*.name' => ['required_if:items.*.source,manual', 'prohibited_unless:items.*.source,manual', 'nullable', 'string', 'max:191'],
            'items.*.unit' => ['required_if:items.*.source,manual', 'prohibited_unless:items.*.source,manual', 'nullable', 'string', 'max:191'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999999999999999'],
            // FormData uses strings; JSON must send money as a string too.
            'items.*.unit_price' => ['bail', 'required', 'string', 'regex:/\A(?:[0-9]{1,16}(?:\.[0-9]{0,2})?|\.[0-9]{1,2})\z/'],
            'items.*.discount' => ['prohibited'],
            'items.*.unit_cost_snapshot' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        $price = 'Harga satuan harus dikirim sebagai teks desimal nonnegatif (maksimal 16 digit sebelum titik dan 2 setelah titik).';

        return ['items.*.unit_price.string' => $price, 'items.*.unit_price.regex' => $price];
    }
}
