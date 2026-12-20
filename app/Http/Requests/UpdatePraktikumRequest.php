<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePraktikumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'coordinator';
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'kode_mk' => [
                'required',
                'string',
                'max:255',
                Rule::unique('praktikums', 'kode_mk')->ignore($this->route('praktikum')),
            ],
            'nama_praktikum' => ['required', 'string', 'max:255'],
            'semester' => ['required', 'integer', 'min:1', 'max:255'],
            'periode_akademik' => ['required', 'string', Rule::in(['Ganjil'])],
            'tahun_ajaran' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode_mk.required' => 'Kode mata kuliah wajib diisi.',
            'kode_mk.unique' => 'Kode mata kuliah sudah digunakan.',
            'kode_mk.max' => 'Kode mata kuliah maksimal 255 karakter.',
            'nama_praktikum.required' => 'Nama praktikum wajib diisi.',
            'nama_praktikum.max' => 'Nama praktikum maksimal 255 karakter.',
            'semester.required' => 'Semester wajib diisi.',
            'semester.integer' => 'Semester harus berupa angka.',
            'semester.min' => 'Semester minimal bernilai 1.',
            'semester.max' => 'Semester maksimal bernilai 255.',
            'periode_akademik.required' => 'Periode akademik wajib dipilih.',
            'periode_akademik.in' => 'Periode akademik yang tersedia saat ini hanya Ganjil.',
            'tahun_ajaran.required' => 'Tahun ajaran wajib diisi.',
            'tahun_ajaran.max' => 'Tahun ajaran maksimal 255 karakter.',
        ];
    }
}
