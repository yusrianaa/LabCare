<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLabComputerRequest extends FormRequest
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
            'laboratorium_id' => ['sometimes', 'required', 'integer', 'exists:laboratorium,id'],
            'kode_komputer' => ['sometimes', 'required', 'string', 'max:50', 'unique:komputer,kode_komputer,' . $this->route('lab_computer')],
            'nama_komputer' => ['sometimes', 'required', 'string', 'max:150'],
            'merk' => ['nullable', 'string', 'max:100'],
            'spesifikasi' => ['nullable', 'string'],
            'kondisi' => ['sometimes', 'required', 'string', 'max:50'],
        ];
    }
}
