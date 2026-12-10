<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TripFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['Admin', 'Staff'], true);
    }

    protected function prepareForValidation(): void
    {
        if (! $this->hasAny(['date_from', 'date_to'])) {
            $this->merge(['date_from' => today()->toDateString(), 'date_to' => today()->toDateString()]);
        }
    }

    public function rules(): array
    {
        return [
            'q' => 'nullable|string|max:100',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('date_from') ? ['after_or_equal:date_from'] : [])],
            'time_from' => 'nullable|date_format:H:i',
            'time_to' => ['nullable', 'date_format:H:i', ...($this->filled('time_from') ? ['after_or_equal:time_from'] : [])],
            'route_id' => 'nullable|integer|exists:tuyen,id',
            'bus_id' => 'nullable|integer|exists:xe,id',
            'status' => 'nullable|in:Open,Closed,Cancelled',
            'page' => 'nullable|integer|min:1',
        ];
    }

    public function context(): array
    {
        // Keep empty dates explicit so “all dates” survives pagination and the return link.
        return array_map(fn ($v) => $v ?? '', $this->validated());
    }

    public function attributes(): array
    {
        return ['q' => 'từ khóa', 'date_from' => 'từ ngày', 'date_to' => 'đến ngày', 'time_from' => 'từ giờ', 'time_to' => 'đến giờ', 'route_id' => 'tuyến xe', 'bus_id' => 'xe', 'status' => 'trạng thái', 'page' => 'trang'];
    }
}
