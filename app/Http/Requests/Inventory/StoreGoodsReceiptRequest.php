<?php

namespace App\Http\Requests\Inventory;

use App\Services\Inventory\UpdateStockService;
use Illuminate\Foundation\Http\FormRequest;

class StoreGoodsReceiptRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('serial_text') && is_string($this->input('serial_text'))) {
            $numbers = preg_split('/\R/', trim($this->input('serial_text')), -1, PREG_SPLIT_NO_EMPTY);
            $this->merge(['serial_numbers' => array_map('trim', $numbers)]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->can('inventory.create') && $this->user()->can('inventory.post');
    }

    public function rules(): array
    {
        return [
            'receipt_date' => ['nullable', 'date_format:Y-m-d'],
            'await_serials' => ['sometimes', 'boolean'],
            'supplier_po_item_id' => ['nullable', 'integer', 'min:1'],
            'product_id' => ['required', 'integer', 'min:1'],
            'warehouse_id' => ['required', 'integer', 'min:1'],
            'request_key' => ['nullable', 'uuid'],
            'reference' => ['nullable', 'string', 'max:50'],
            'quantity' => ['required', UpdateStockService::validateWholeUnitQuantity(...)],
            'serial_numbers' => ['sometimes', 'array'],
            'serial_numbers.*' => ['required', 'string', 'max:120', 'distinct:ignore_case'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
