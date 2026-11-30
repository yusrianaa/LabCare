<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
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
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'lab_id' => ['required', 'integer', 'exists:labs,id'],
            'tanggal_pakai' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'keperluan' => ['required', 'string', 'max:1000'],
            'jumlah_peserta' => ['required', 'integer', 'min:1'],
            'computers' => ['nullable', 'array'],
            'computers.*.lab_computer_id' => ['required_with:computers', 'integer', 'distinct', 'exists:lab_computers,id'],
            'computers.*.catatan_kondisi' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_pakai.after_or_equal' => 'Tanggal pemakaian tidak boleh di masa lalu.',
            'jam_selesai.after' => 'Jam selesai harus lebih besar dari jam mulai.',
            'computers.*.lab_computer_id.distinct' => 'Unit komputer yang sama tidak boleh dipilih dua kali dalam satu reservasi.',
        ];
    }

}
