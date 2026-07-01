<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveQueryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        if ($this->has('query_id') && $this->query_id === null) {
            $this->request->remove('query_id');
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $query = new QueryRequest();

        return array_merge([
            'title' => ['required', 'string', 'min:1', 'max:255'],
            'query_id' => ['nullable', 'integer'],
        ], $query->rules());
    }
}
