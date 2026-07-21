<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SuggestedValuesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'source'  => ['required', 'string'],
            'column'  => ['required', 'string'],
            'search'  => ['sometimes', 'nullable', 'string', 'max:255'],
            'limit'   => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'page'    => ['sometimes', 'integer', 'min:1'],
            'filters' => ['sometimes', 'array'],
        ];
    }
}
