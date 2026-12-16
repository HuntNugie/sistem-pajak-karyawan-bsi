<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ParameterPajakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return match ($this->input('section')) {
            'ptkp' => [
                'status_ptkp' => [
                    'required',
                    'string',
                    'max:10',
                    $this->isMethod('post')
                        ? Rule::unique('ptkp', 'status_ptkp')
                        : 'string',
                ],
                'kategori_ter' => ['required', Rule::in(['A', 'B', 'C'])],
                'nilai_ptkp' => ['required', 'numeric', 'min:0'],
                'keterangan' => ['nullable', 'string', 'max:150'],
            ],
            'tarif_ter' => [
                'kategori_ter' => ['required', Rule::in(['A', 'B', 'C'])],
                'batas_bawah' => ['required', 'numeric', 'min:0'],
                'batas_atas' => ['nullable', 'numeric', 'gt:batas_bawah'],
                'tarif' => ['required', 'numeric', 'min:0', 'max:100'],
            ],
            'tarif_pasal17' => [
                'batas_bawah' => ['required', 'numeric', 'min:0'],
                'batas_atas' => ['nullable', 'numeric', 'gt:batas_bawah'],
                'tarif' => ['required', 'numeric', 'min:0', 'max:100'],
            ],
            'biaya_jabatan' => [
                'persentase' => ['required', 'numeric', 'min:0', 'max:100'],
                'maksimal_bulanan' => ['required', 'numeric', 'min:0'],
                'maksimal_tahunan' => ['required', 'numeric', 'min:0'],
                'keterangan' => ['nullable', 'string', 'max:500'],
            ],
            default => [],
        };
    }

    public function messages(): array
    {
        return [
            'batas_atas.gt' => 'Batas atas harus lebih besar daripada batas bawah.',
            'status_ptkp.unique' => 'Status PTKP tersebut sudah terdaftar.',
        ];
    }
}
