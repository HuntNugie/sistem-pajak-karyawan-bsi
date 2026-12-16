<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KaryawanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $karyawanId = $this->route('karyawan')?->id_karyawan ?? $this->route('karyawan');

        return [
            'nip' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('karyawan', 'nip')->ignore($karyawanId, 'id_karyawan'),
            ],
            'nama' => ['required', 'string', 'max:120'],
            'id_jabatan' => ['required', 'integer', 'exists:jabatan,id_jabatan'],
            'status_ptkp' => ['required', 'string', 'exists:ptkp,status_ptkp'],
            'status_kerja' => ['required', Rule::in(['aktif', 'berhenti'])],
            'bulan_berhenti' => ['nullable', 'required_if:status_kerja,berhenti', 'integer', 'between:1,12'],
            'tahun_berhenti' => ['nullable', 'required_if:status_kerja,berhenti', 'integer', 'between:2020,2100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('status_kerja', 'aktif') === 'aktif') {
            $this->merge([
                'bulan_berhenti' => null,
                'tahun_berhenti' => null,
            ]);
        }
    }

    public function messages(): array
    {
        return [
            'nip.unique' => 'Kode/NIP karyawan sudah digunakan.',
            'nama.required' => 'Nama karyawan wajib diisi.',
            'id_jabatan.required' => 'Jabatan wajib dipilih.',
            'id_jabatan.exists' => 'Jabatan yang dipilih tidak valid.',
            'status_ptkp.required' => 'Status PTKP wajib dipilih.',
            'status_ptkp.exists' => 'Status PTKP yang dipilih tidak valid.',
            'bulan_berhenti.required_if' => 'Bulan berhenti wajib diisi jika status kerja berhenti.',
            'tahun_berhenti.required_if' => 'Tahun berhenti wajib diisi jika status kerja berhenti.',
        ];
    }
}
