<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;

class UpdateQuotationRequest extends StoreQuotationRequest
{
    public function authorize(): bool { return $this->user()?->can('quotations.update') ?? false; }
}
