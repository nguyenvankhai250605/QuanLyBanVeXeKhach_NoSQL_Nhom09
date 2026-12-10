<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['bien_so' => mb_strtoupper(trim((string) $this->bien_so))]);
    }

    public function rules(): array
    {
        return ['bien_so' => ['required', 'string', 'max:32', Rule::unique('xe', 'bien_so')->ignore($this->route('id'))], 'hang_xe' => 'nullable|string|max:64', 'loai_xe' => 'required|string|max:32', 'so_tang' => 'required|integer|min:1|max:2', 'so_ghe' => 'required|integer|min:1|max:80', 'mau_ghe' => 'required|in:2-2,1-1,1-1-1', 'nam_san_xuat' => 'nullable|integer|min:1990|max:'.(now()->year + 1), 'tien_ich' => 'nullable|string|max:1000', 'is_active' => 'sometimes|boolean'];
    }
}
