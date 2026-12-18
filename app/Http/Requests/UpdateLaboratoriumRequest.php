<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLaboratoriumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'coordinator';
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('laboratoriums', 'nama')->ignore($this->route('laboratorium')),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama laboratorium wajib diisi.',
            'nama.max' => 'Nama laboratorium maksimal 255 karakter.',
            'nama.unique' => 'Nama laboratorium sudah digunakan.',
        ];
    }
}
