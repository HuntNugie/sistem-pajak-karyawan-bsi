<?php

namespace App\Http\Requests;

use App\Models\Karyawan;
use App\Models\Penghasilan;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PenghasilanRequest extends FormRequest
{
    private ?Penghasilan $previewRecord = null;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $penghasilan = $this->route('penghasilan');
        $preview = $this->routeIs('penghasilan.preview');
        if ($preview && filter_var($this->input('id_penghasilan'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
            $this->previewRecord = Penghasilan::find($this->integer('id_penghasilan'));
            $penghasilan = $this->previewRecord;
        }
        $nominalRules = ['bail', 'required', 'numeric', 'min:0', 'max:'.Penghasilan::MAX_NOMINAL, 'decimal:0,2'];

        return [
            ...($preview ? ['id_penghasilan' => ['nullable', 'integer', 'min:1']] : []),
            'id_karyawan' => [
                'bail',
                'required',
                'integer',
                'exists:karyawan,id_karyawan',
                Rule::unique('penghasilan', 'id_karyawan')
                    ->where(fn ($query) => $query
                        ->where('masa_pajak', $this->integer('masa_pajak'))
                        ->where('tahun_pajak', $this->integer('tahun_pajak')))
                    ->ignore($penghasilan instanceof Penghasilan ? $penghasilan->getKey() : null, 'id_penghasilan'),
            ],
            'masa_pajak' => ['required', 'integer', 'between:1,12'],
            'tahun_pajak' => ['required', 'integer', 'between:2020,2100'],
            'gaji_pokok' => $nominalRules,
            'tunjangan' => $nominalRules,
            'iuran_pensiun' => $nominalRules,
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['gaji_pokok', 'tunjangan', 'iuran_pensiun'] as $field) {
            $value = $this->input($field);
            if (is_float($value)) {
                $this->merge([$field => json_encode($value)]);
            } elseif ($field !== 'gaji_pokok' && ($value === null || $value === '')) {
                $this->merge([$field => '0']);
            }
        }
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->routeIs('penghasilan.preview') && $this->filled('id_penghasilan') && $this->previewRecord === null) {
                $validator->errors()->add('id_penghasilan', 'Transaksi yang akan dikoreksi tidak ditemukan.');
            }

            $gross = BigDecimal::of($this->input('gaji_pokok'))->plus($this->input('tunjangan'));
            if ($gross->isGreaterThan(Penghasilan::MAX_NOMINAL)) {
                $validator->errors()->add('gaji_pokok', 'Jumlah gaji pokok dan tunjangan melebihi batas nominal yang dapat disimpan.');
            }
            if ($gross->isLessThan($this->input('iuran_pensiun'))) {
                $validator->errors()->add('iuran_pensiun', 'Iuran pensiun tidak boleh melebihi penghasilan bruto.');
            }

            $karyawan = Karyawan::find($this->integer('id_karyawan'));
            if ($karyawan === null || ! $karyawan->canReceiveIncome($this->integer('masa_pajak'), $this->integer('tahun_pajak'))) {
                $validator->errors()->add('masa_pajak', 'Karyawan tidak dapat menerima penghasilan pada periode yang dipilih.');
            }
        }];
    }

    public function previewRecord(): ?Penghasilan
    {
        return $this->previewRecord;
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
            'numeric' => ':attribute harus berupa angka.',
            'decimal' => ':attribute boleh memiliki paling banyak dua angka desimal.',
            'gaji_pokok.max' => 'Gaji pokok melebihi batas nominal yang dapat disimpan.',
            'tunjangan.max' => 'Tunjangan melebihi batas nominal yang dapat disimpan.',
            'iuran_pensiun.max' => 'Iuran pensiun melebihi batas nominal yang dapat disimpan.',
        ];
    }

    public function attributes(): array
    {
        return [
            'gaji_pokok' => 'Gaji pokok',
            'tunjangan' => 'Tunjangan',
            'iuran_pensiun' => 'Iuran pensiun',
        ];
    }
}
