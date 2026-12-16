<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JabatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $jabatanId = $this->route('jabatan')?->id_jabatan ?? $this->route('jabatan');

        return [
            'nama_jabatan' => [
                'required',
                'string',
                'max:100',
                Rule::unique('jabatan', 'nama_jabatan')->ignore($jabatanId, 'id_jabatan'),
            ],
            'tunjangan_jabatan' => ['required', 'numeric', 'min:0', 'max:999999999999', 'decimal:0,2'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tunjangan_jabatan' => $this->input('tunjangan_jabatan') === null || $this->input('tunjangan_jabatan') === ''
                ? 0
                : $this->input('tunjangan_jabatan'),
        ]);
    }

    public function messages(): array
    {
        return [
            'nama_jabatan.required' => 'Nama jabatan wajib diisi.',
            'nama_jabatan.unique' => 'Nama jabatan sudah terdaftar.',
            'tunjangan_jabatan.required' => 'Tunjangan jabatan wajib diisi (isi 0 jika tidak ada).',
            'tunjangan_jabatan.numeric' => 'Tunjangan jabatan harus berupa angka.',
            'tunjangan_jabatan.min' => 'Tunjangan jabatan tidak boleh kurang dari Rp0.',
        ];
    }
}
