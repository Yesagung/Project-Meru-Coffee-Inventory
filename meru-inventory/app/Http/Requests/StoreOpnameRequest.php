<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOpnameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'tanggal_jadwal' => ['required', 'date'],
            'kategori' => ['required', 'in:minuman,makanan'],
        ];
    }
}
