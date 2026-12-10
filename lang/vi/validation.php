<?php

return [
    'required' => ':attribute không được để trống.', 'email' => ':attribute phải là địa chỉ email hợp lệ.',
    'string' => ':attribute phải là chuỗi ký tự.', 'integer' => ':attribute phải là số nguyên.',
    'min' => ['string' => ':attribute cần ít nhất :min ký tự.', 'numeric' => ':attribute phải từ :min trở lên.', 'array' => ':attribute cần ít nhất :min phần tử.'],
    'max' => ['string' => ':attribute tối đa :max ký tự.', 'numeric' => ':attribute không vượt quá :max.', 'array' => ':attribute tối đa :max phần tử.'],
    'confirmed' => 'Xác nhận :attribute không khớp.', 'date_format' => ':attribute không đúng định dạng :format.',
    'in' => ':attribute không hợp lệ.', 'regex' => ':attribute không đúng định dạng.', 'distinct' => ':attribute bị trùng.', 'array' => ':attribute phải là danh sách.', 'boolean' => ':attribute phải là có hoặc không.',
];
