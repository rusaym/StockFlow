<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-items') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:32', 'alpha_dash', 'unique:items,sku'],
            'name' => ['required', 'string', 'max:120'],
            'unit' => ['required', 'string', 'max:16'],
            'reorder_level' => ['required', 'numeric', 'decimal:0,3', 'min:0'],
        ];
    }
}
