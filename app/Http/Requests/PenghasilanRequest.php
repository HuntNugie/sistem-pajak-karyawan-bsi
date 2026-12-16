<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PenghasilanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $penghasilanId = $this->route('penghasilan')?->id_penghasilan ?? $this->route('penghasilan');

        return [
            'id_karyawan' => [
                'required',
                'integer',
                'exists:karyawan,id_karyawan',
                Rule::unique('penghasilan', 'id_karyawan')
                    ->where(fn ($query) => $query
                        ->where('masa_pajak', $this->input('masa_pajak'))
                        ->where('tahun_pajak', $this->input('tahun_pajak')))
                    ->ignore($penghasilanId, 'id_penghasilan'),
            ],
            'masa_pajak' => ['required', 'integer', 'between:1,12'],
            'tahun_pajak' => ['required', 'integer', 'between:2020,2100'],
            'gaji_pokok' => ['required', 'numeric', 'min:0', 'max:999999999999', 'decimal:0,2'],
            'tunjangan' => ['nullable', 'numeric', 'min:0', 'max:999999999999', 'decimal:0,2'],
            'iuran_pensiun' => ['nullable', 'numeric', 'min:0', 'max:999999999999', 'decimal:0,2'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tunjangan' => $this->input('tunjangan') === null || $this->input('tunjangan') === ''
                ? 0
                : $this->input('tunjangan'),
            'iuran_pensiun' => $this->input('iuran_pensiun') === null || $this->input('iuran_pensiun') === ''
                ? 0
                : $this->input('iuran_pensiun'),
        ]);
    }

    public function messages(): array
    {
        return [
            'id_karyawan.required' => 'Karyawan wajib dipilih.',
            'id_karyawan.exists' => 'Data karyawan tidak ditemukan.',
            'id_karyawan.unique' => 'Data penghasilan untuk karyawan dan periode pajak (bulan & tahun) ini sudah tercatat. Tidak diperkenankan input ganda.',
            'masa_pajak.required' => 'Bulan pajak wajib dipilih.',
            'masa_pajak.between' => 'Bulan pajak harus antara 1 sampai 12.',
            'tahun_pajak.required' => 'Tahun pajak wajib diisi.',
            'gaji_pokok.required' => 'Gaji pokok wajib diisi.',
            'gaji_pokok.min' => 'Gaji pokok tidak boleh bernilai negatif.',
            'tunjangan.min' => 'Tunjangan tidak boleh bernilai negatif.',
            'iuran_pensiun.min' => 'Iuran pensiun tidak boleh bernilai negatif.',
        ];
    }
}
