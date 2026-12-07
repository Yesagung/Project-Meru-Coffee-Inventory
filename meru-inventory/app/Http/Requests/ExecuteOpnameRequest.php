<?php

namespace App\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;

class ExecuteOpnameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaf() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $raw = $this->input('stok_fisik', []);
        if (is_array($raw)) {
            $normalized = [];
            foreach ($raw as $key => $val) {
                $normalized[$key] = Format::normalizeDecimal($val);
            }
            $this->merge(['stok_fisik' => $normalized]);
        }
    }

    public function rules(): array
    {
        return [
            'stok_fisik' => ['required', 'array', 'min:1'],
            'stok_fisik.*' => ['required', 'numeric', 'min:0'],
        ];
    }
}
