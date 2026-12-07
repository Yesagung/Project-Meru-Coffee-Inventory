<?php

namespace App\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;

class StoreWeeklyEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaf() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'stok_awal' => Format::normalizeDecimal($this->input('stok_awal')),
            'penerimaan' => Format::normalizeDecimal($this->input('penerimaan', '0')),
            'terbuang' => Format::normalizeDecimal($this->input('terbuang', '0')),
            'stok_akhir' => Format::normalizeDecimal($this->input('stok_akhir')),
        ]);
    }

    public function rules(): array
    {
        return [
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'tanggal' => ['required', 'date', 'before_or_equal:'.now()->toDateString()],
            'stok_awal' => ['nullable', 'numeric', 'min:0'],
            'penerimaan' => ['required', 'numeric', 'min:0'],
            'terbuang' => ['required', 'numeric', 'min:0'],
            'alasan_terbuang' => ['nullable', 'string', 'max:255'],
            'stok_akhir' => ['required', 'numeric', 'min:0'],
            'alasan_penyesuaian' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $terbuang = (float) $this->input('terbuang', 0);
            $alasanTerbuang = trim((string) $this->input('alasan_terbuang', ''));
            if ($terbuang > 0 && $alasanTerbuang === '') {
                $validator->errors()->add('alasan_terbuang', 'Alasan terbuang/rusak wajib diisi bila jumlah terbuang lebih dari 0.');
            }
        });
    }
}
