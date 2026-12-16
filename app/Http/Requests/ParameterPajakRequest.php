<?php

namespace App\Http\Requests;

use App\StatusPtkp;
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
        return $this->routeIs('parameter-pajak.ptkp.*')
            ? array_merge([
                'nilai_ptkp' => ['required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
                'keterangan' => ['nullable', 'string', 'max:150'],
            ], $this->isMethod('POST') ? [
                'status_ptkp' => ['required', Rule::enum(StatusPtkp::class), 'unique:ptkp,status_ptkp'],
            ] : [])
            : [];
    }
}
