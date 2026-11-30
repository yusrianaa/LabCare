<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLabComputerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'laboratorium_id' => ['required', 'integer', 'exists:laboratorium,id'],
            'kode_komputer' => ['required', 'string', 'max:50', 'unique:komputer,kode_komputer'],
            'nama_komputer' => ['required', 'string', 'max:150'],
            'merk' => ['nullable', 'string', 'max:100'],
            'spesifikasi' => ['nullable', 'string'],
        'kondisi' => ['required', 'string', 'max:50'],
        ];
    }
}