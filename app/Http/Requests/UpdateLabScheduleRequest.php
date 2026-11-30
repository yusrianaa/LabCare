<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLabScheduleRequest extends FormRequest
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
        'user_id' => ['sometimes', 'required', 'integer', 'exists:users,id'],
        'tanggal_penggunaan' => ['sometimes', 'required', 'date'],
        'waktu_mulai' => ['sometimes', 'required', 'date_format:H:i'],
        'waktu_selesai' => ['sometimes', 'required', 'date_format:H:i', 'after:waktu_mulai'],
        'keperluan' => ['sometimes', 'required', 'string', 'max:255'],
        'status' => ['sometimes', 'string', 'max:50'],
        ];
    }
}