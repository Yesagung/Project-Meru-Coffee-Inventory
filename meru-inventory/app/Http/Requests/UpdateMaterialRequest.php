<?php

namespace App\Http\Requests;

use App\Models\Material;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'konversi_ke_satuan_catat' => Format::normalizeDecimal($this->input('konversi_ke_satuan_catat')),
        ]);
    }

    public function rules(): array
    {
        /** @var Material $material */
        $material = $this->route('material');

        return [
            'nama' => ['required', 'string', 'max:100', Rule::unique('materials', 'nama')->ignore($material->id)],
            'kategori' => ['required', 'in:minuman,makanan'],
            'kelompok' => ['nullable', 'string', 'max:100'],
            'is_kritis' => ['required', 'boolean'],
            'satuan_beli' => ['nullable', 'string', 'max:50'],
            'isi_per_satuan_beli' => ['nullable', 'string', 'max:100'],
            'satuan_catat' => ['nullable', 'string', 'max:50'],
            'konversi_ke_satuan_catat' => ['nullable', 'numeric', 'min:0.001'],
            'lead_time_hari' => ['nullable', 'required_if:is_kritis,1', 'integer', 'min:1', 'max:255'],
            'status_data' => ['nullable', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
