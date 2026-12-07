<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaf() ?? false;
    }

    public function rules(): array
    {
        return [
            'opname_item_id' => ['nullable', 'integer', 'exists:opname_items,id', 'required_without:weekly_entry_id'],
            'weekly_entry_id' => ['nullable', 'integer', 'exists:weekly_entries,id', 'required_without:opname_item_id'],
            'alasan' => ['required', 'string', 'max:1000'],
        ];
    }
}
