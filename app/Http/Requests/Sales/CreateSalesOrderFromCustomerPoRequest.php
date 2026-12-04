<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;

/** Field sama dengan QuotationController::convert agar QuotationService menerima data yang identik. */
class CreateSalesOrderFromCustomerPoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sales_orders.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'order_date' => ['required', 'date'],
            'delivery_date' => ['required', 'date', 'after_or_equal:order_date'],
            'shipment_method' => ['required', 'string', 'max:191'],
            'ship_to_name' => ['nullable', 'string', 'max:191'],
            'ship_to_address' => ['nullable', 'string'],
            'peripheral_notes' => ['nullable', 'string'],
        ];
    }
}
