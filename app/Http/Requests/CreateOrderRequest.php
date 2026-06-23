<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'external_id'      => ['nullable', 'string', 'max:255'],
            'customer_name'    => ['required', 'string', 'max:255'],
            'phone'            => ['required', 'string', 'max:50'],
            'pickup_address'   => ['required', 'string', 'max:500'],
            'delivery_address' => ['required', 'string', 'max:500'],
            'delivery_date'    => ['required', 'date_format:Y-m-d'],
        ];
    }
}
