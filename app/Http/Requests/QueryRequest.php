<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class QueryRequest extends FormRequest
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
            'query'              => ['required', 'array'],
            'query.from'         => ['required', 'string'],
            'query.select'       => ['sometimes', 'array'],
            'query.select.*.source' => ['required_with:query.select', 'string'],
            'query.select.*.column' => ['required_with:query.select', 'string'],
            'query.joins'        => ['sometimes', 'array'],
            'query.conditions'   => ['sometimes', 'array'],
            'query.order_by'     => ['sometimes', 'array'],
//            'query_id'           => ['sometimes', 'integer', 'exists:queries,id'],
        ];
    }
}
