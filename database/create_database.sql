-- Chỉ tạo CSDL mới, không xóa CSDL đã có.
-- Chạy trong phpMyAdmin/HeidiSQL trước lệnh php artisan migrate --seed.
CREATE DATABASE IF NOT EXISTS ve_xe_nosql_arango
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
