<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi registrasi Customer PO (prototype: nomor, quotation Approved, tanggal, lampiran wajib). */
class StoreCustomerPurchaseOrderRequest extends FormRequest
{
    /**
     * Batas ukuran lampiran (KB). Prototype tidak menentukan batas.
     * [TIDAK TERCANTUM DI REFERENSI — PERLU KONFIRMASI] -> sementara 5 MB.
     */
    public const MAX_ATTACHMENT_KB = 5120;

    public function authorize(): bool
    {
        return $this->user()?->can('customer_pos.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'po_number' => ['required', 'string', 'max:120', Rule::unique('customer_purchase_orders', 'po_number')],
            'quotation_id' => [
                'required', 'integer',
                Rule::exists('quotations', 'quotation_id')
                    ->where(fn ($q) => $q->where('status', 'Approved')->whereNull('deleted_at')),
                Rule::unique('sales_orders', 'quotation_id'),
            ],
            'received_date' => ['required', 'date'],
            'attachment' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.self::MAX_ATTACHMENT_KB],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'po_number.required' => 'Nomor Customer PO wajib diisi.',
            'po_number.unique' => 'Nomor Customer PO sudah digunakan.',
            'quotation_id.required' => 'Pilih quotation yang disetujui.',
            'quotation_id.exists' => 'Quotation harus berstatus Approved dan aktif.',
            'quotation_id.unique' => 'Quotation ini sudah memiliki Sales Order.',
            'received_date.required' => 'Tanggal diterima wajib diisi.',
            'attachment.required' => 'Lampiran dokumen PO wajib diunggah.',
            'attachment.mimes' => 'Lampiran harus berformat PDF, JPG, atau PNG.',
            'attachment.max' => 'Ukuran lampiran maksimal '.(self::MAX_ATTACHMENT_KB / 1024).' MB.',
        ];
    }
}
