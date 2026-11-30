<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLabRequest extends FormRequest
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
            'nama_laboratorium' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('laboratorium', 'nama_laboratorium')->ignore($this->route('lab'))],
            'lokasi' => ['sometimes', 'required', 'string', 'max:150'],
            'kapasitas' => ['sometimes', 'required', 'integer', 'min:1'],
        ];
    }
}