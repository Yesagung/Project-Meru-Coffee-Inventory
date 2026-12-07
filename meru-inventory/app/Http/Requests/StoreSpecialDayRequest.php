<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSpecialDayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date', 'unique:special_days,tanggal'],
            'keterangan' => ['required', 'string', 'max:255'],
        ];
    }
}
