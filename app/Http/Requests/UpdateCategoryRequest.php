<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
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
        $categoryId = $this->route('category') ?? $this->route('id');
        if (is_object($categoryId)) {
            $categoryId = $categoryId->id;
        }

        return [
            'parent_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
                Rule::notIn([$categoryId]),
            ],
            'translations'                 => ['required', 'array'],
            'translations.ar'              => ['required', 'array'],
            'translations.ar.name'         => ['required', 'string', 'max:255'],
            'translations.ar.description'  => ['nullable', 'string'],
            'translations.en'              => ['required', 'array'],
            'translations.en.name'         => ['required', 'string', 'max:255'],
            'translations.en.description'  => ['nullable', 'string'],
        ];
    }
}
