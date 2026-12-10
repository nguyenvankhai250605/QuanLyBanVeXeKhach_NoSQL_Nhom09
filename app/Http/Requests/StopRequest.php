<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StopRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['tuyen_id' => 'required|integer|exists:tuyen,id', 'ten' => 'required|string|max:150', 'dia_chi' => 'required|string|max:255', 'thu_tu' => ['required', 'integer', 'min:1', 'max:999', Rule::unique('diem_don_tra', 'thu_tu')->where('tuyen_id', $this->input('tuyen_id'))->ignore($this->route('id'))], 'so_phut' => 'required|integer|min:0|max:10080', 'cho_don' => 'sometimes|boolean', 'cho_tra' => 'sometimes|boolean', 'is_active' => 'sometimes|boolean'];
    }
}
