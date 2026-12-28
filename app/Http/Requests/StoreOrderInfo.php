<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderInfo extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'delivery_address'     => ['required', 'string'],
            'payment_method'       => ['required', 'in:cash_on_delivery,electronic'],
            'payment_reference'    => ['required_if:payment_method,electronic', 'nullable', 'string', 'max:100'],
            'items'                => ['required', 'array', 'min:1'],
            'items.*.book_id'      => ['required', 'exists:books,id'],
            'items.*.quantity'     => ['required', 'integer', 'min:1'],
            'items.*.return_date'  => ['required', 'date', 'after:today'],];
    }
}
