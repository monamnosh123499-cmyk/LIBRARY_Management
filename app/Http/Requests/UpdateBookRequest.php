<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookRequest extends FormRequest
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
            'translations'                => ['sometimes', 'array'],
            'translations.ar'             => ['required_with:translations', 'array'],
            'translations.ar.name'        => ['required_with:translations.ar', 'string', 'max:255'],
            'translations.ar.author'      => ['required_with:translations.ar', 'string', 'max:255'],
            'translations.ar.description' => ['nullable', 'string'],
            'translations.en'             => ['required_with:translations', 'array'],
            'translations.en.name'        => ['required_with:translations.en', 'string', 'max:255'],
            'translations.en.author'      => ['required_with:translations.en', 'string', 'max:255'],
            'translations.en.description' => ['nullable', 'string'],

            'price'          => ['sometimes', 'numeric', 'min:0'],
            'quantity'       => ['sometimes', 'integer', 'min:0'],
            'image_path'     => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'category_ids'   => ['sometimes', 'array', 'min:1'],
            'category_ids.*' => [
                'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
            ],
        ];
    }
}
