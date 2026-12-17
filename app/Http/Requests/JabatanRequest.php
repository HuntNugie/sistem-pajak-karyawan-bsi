<?php

namespace App\Http\Requests;

use App\Models\Jabatan;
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
        $jabatan = $this->route('jabatan');
        $namaUnik = Rule::unique('jabatan', 'nama_jabatan');

        if ($jabatan instanceof Jabatan) {
            $namaUnik->ignore($jabatan);
        }

        return [
            'nama_jabatan' => [
                'required',
                'string',
                'max:100',
                $namaUnik,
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
            'nama_jabatan.string' => 'Nama jabatan harus berupa teks.',
            'nama_jabatan.max' => 'Nama jabatan maksimal :max karakter.',
            'nama_jabatan.unique' => 'Nama jabatan sudah terdaftar.',
            'tunjangan_jabatan.required' => 'Isi tunjangan jabatan dengan nominal yang valid.',
            'tunjangan_jabatan.numeric' => 'Tunjangan jabatan harus berupa angka.',
            'tunjangan_jabatan.min' => 'Tunjangan jabatan tidak boleh kurang dari Rp0.',
            'tunjangan_jabatan.max' => 'Tunjangan jabatan maksimal Rp999.999.999.999.',
            'tunjangan_jabatan.decimal' => 'Tunjangan jabatan boleh memiliki maksimal dua angka desimal.',
        ];
    }
}
