<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLabScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
        'laboratorium_id' => ['required', 'integer', 'exists:laboratorium,id'],
        'user_id' => ['required', 'integer', 'exists:users,id'],
        'tanggal_penggunaan' => ['required', 'date'],
        'waktu_mulai' => ['required', 'date_format:H:i'],
        'waktu_selesai' => ['required', 'date_format:H:i', 'after:waktu_mulai'],
        'keperluan' => ['required', 'string', 'max:255'],
        'status' => ['nullable', 'string', 'max:50'],
        ];
    }
}