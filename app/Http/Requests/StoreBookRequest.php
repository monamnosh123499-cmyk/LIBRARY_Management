<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'translations'                => ['required', 'array'],
            'translations.ar'             => ['required', 'array'],
            'translations.ar.name'        => ['required', 'string', 'max:255'],
            'translations.ar.author'      => ['required', 'string', 'max:255'],
            'translations.ar.description' => ['nullable', 'string'],
            'translations.en'             => ['required', 'array'],
            'translations.en.name'        => ['required', 'string', 'max:255'],
            'translations.en.author'      => ['required', 'string', 'max:255'],
            'translations.en.description' => ['nullable', 'string'],

            'price'          => ['required', 'numeric', 'min:0'],
            'quantity'       => ['required', 'integer', 'min:0'],
            'image_path'     => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'category_ids'   => ['nullable', 'array'],
            'category_ids.*' => [
                'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
            ],
        ];
    }
}
