<?php

namespace App\Http\Requests;

use App\StatusPtkp;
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
        return [
            'nama' => ['required', 'string', 'max:120'],
            'id_jabatan' => ['required', 'integer', 'exists:jabatan,id_jabatan'],
            'status_perkawinan' => ['required', Rule::in(['TK', 'K'])],
            'jumlah_tanggungan' => ['required', 'integer', 'between:0,3'],
            'status_ptkp' => ['required', Rule::enum(StatusPtkp::class), 'exists:ptkp,status_ptkp'],
            'status_kerja' => ['required', Rule::in(['aktif', 'berhenti'])],
            'bulan_berhenti' => ['nullable', 'required_if:status_kerja,berhenti', 'integer', 'between:1,12'],
            'tahun_berhenti' => ['nullable', 'required_if:status_kerja,berhenti', 'integer', 'between:2020,2100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $perkawinan = $this->input('status_perkawinan');
        $tanggungan = $this->input('jumlah_tanggungan');
        $this->merge([
            'status_ptkp' => is_string($perkawinan) && (is_string($tanggungan) || is_int($tanggungan))
                ? $perkawinan.'/'.$tanggungan
                : null,
        ]);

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
            'nama.required' => 'Nama karyawan wajib diisi.',
            'id_jabatan.required' => 'Jabatan wajib dipilih.',
            'id_jabatan.exists' => 'Jabatan yang dipilih tidak valid.',
            'status_ptkp.required' => 'Status PTKP wajib dipilih.',
            'status_ptkp.exists' => 'Status PTKP belum tersedia di master parameter pajak.',
            'bulan_berhenti.required_if' => 'Bulan berhenti wajib diisi jika status kerja berhenti.',
            'tahun_berhenti.required_if' => 'Tahun berhenti wajib diisi jika status kerja berhenti.',
        ];
    }
}
