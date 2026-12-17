<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLabScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lab_id' => ['sometimes', 'required', 'integer', 'exists:laboratorium,id'],
            'hari' => ['sometimes', 'required', Rule::in(['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'])],
            'jam_mulai' => ['sometimes', 'required', 'date_format:H:i'],
            'jam_selesai' => ['sometimes', 'required', 'date_format:H:i'],
            'kegiatan' => ['sometimes', 'required', 'string', 'max:150'],
            'penanggung_jawab' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
