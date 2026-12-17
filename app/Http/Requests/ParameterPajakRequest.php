<?php

namespace App\Http\Requests;

use App\StatusPtkp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ParameterPajakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return $this->routeIs('parameter-pajak.ptkp.*')
            ? array_merge([
                'nilai_ptkp' => ['required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
                'keterangan' => ['nullable', 'string', 'max:150'],
            ], $this->isMethod('POST') ? [
                'status_ptkp' => ['bail', 'required', 'string', Rule::enum(StatusPtkp::class), 'unique:ptkp,status_ptkp'],
            ] : [])
            : [];
    }

    public function messages(): array
    {
        return [
            'status_ptkp.required' => 'Pilih status PTKP.',
            'status_ptkp.string' => 'Pilih status PTKP dari daftar yang tersedia.',
            'status_ptkp.'.Enum::class => 'Status PTKP tidak termasuk dalam daftar yang didukung.',
            'status_ptkp.unique' => 'Status PTKP sudah tersedia di master.',
            'nilai_ptkp.required' => 'Nilai PTKP wajib diisi.',
            'nilai_ptkp.numeric' => 'Nilai PTKP harus berupa angka.',
            'nilai_ptkp.min' => 'Nilai PTKP tidak boleh negatif.',
            'nilai_ptkp.max' => 'Nilai PTKP maksimal Rp9.999.999.999.999,99.',
            'nilai_ptkp.decimal' => 'Nilai PTKP boleh memiliki maksimal dua angka desimal.',
            'keterangan.string' => 'Keterangan harus berupa teks.',
            'keterangan.max' => 'Keterangan maksimal :max karakter.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        if ($this->routeIs('parameter-pajak.ptkp.update')) {
            return route('parameter-pajak.index', ['tab' => 'ptkp', 'edit' => $this->route('statusPtkp')]);
        }

        return parent::getRedirectUrl();
    }
}
