<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DecideAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'keputusan' => ['required', 'in:disetujui,ditolak'],
            'catatan_keputusan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
