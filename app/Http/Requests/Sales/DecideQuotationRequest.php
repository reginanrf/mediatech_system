<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;

class DecideQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('quotations.approve') ?? false;
    }

    public function rules(): array
    {
        return ['decision' => ['required', 'in:Approved,Rejected'], 'reason' => ['required_if:decision,Rejected', 'nullable', 'string', 'max:2000']];
    }
}
