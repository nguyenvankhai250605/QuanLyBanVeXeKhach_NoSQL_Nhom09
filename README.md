# Hệ thống quản lý bán vé xe khách

**Đồ án học phần Dữ liệu NoSQL · Nhóm 9**

Website Laravel để tra cứu tuyến xe, chọn chuyến, giữ ghế, đặt vé và soát vé. Hệ thống dùng MySQL để lưu giao dịch vé, kết hợp bốn hệ NoSQL để xử lý đánh giá, bộ nhớ đệm, nhật ký và mạng lưới tuyến.

## Chức năng theo vai trò

| Vai trò | Chức năng |
| --- | --- |
| **Khách hàng** | Tìm chuyến, chọn ghế và điểm đón trả, đặt vé, xem vé đã mua, đánh giá chuyến đã đi, bình luận và xem gợi ý hành trình. |
| **Nhân viên** | Xem danh sách hành khách theo chuyến và kiểm tra mã vé khi đón khách. |
| **Quản trị viên** | Quản lý tuyến, xe, chuyến, tài khoản và tin tức. Xem nhật ký, thống kê NoSQL và đồng bộ mạng lưới tuyến. |

## Kiến trúc và lưu trữ

Giao diện dùng Blade, CSS và JavaScript. Laravel thực hiện nghiệp vụ đặt vé và gọi gateway FastAPI cho các chức năng dùng NoSQL.

```mermaid
flowchart TB
    Web["Trình duyệt"] --> App["Laravel"]
    App --> SQL["MySQL"]
    App --> Gateway["Gateway FastAPI"]
    Gateway --> Mongo["MongoDB"]
    Gateway --> Redis["Redis"]
    Gateway --> Cassandra["Cassandra"]
    Gateway --> Arango["ArangoDB"]
```

| Cơ sở dữ liệu | Dữ liệu trong dự án |
| --- | --- |
| **MySQL** | Tài khoản, tuyến, xe, lịch chạy, ghế, đơn đặt vé, thanh toán và vé. |
| **MongoDB** | Đánh giá chuyến đi và bình luận tin tức. |
| **Redis** | Cache tìm chuyến và danh sách chuyến vừa xem. |
| **Cassandra** | Nhật ký hoạt động, tra cứu theo người dùng và tháng. |
| **ArangoDB** | Đồ thị địa điểm và tuyến, tra hành trình trực tiếp hoặc qua một điểm trung chuyển. |

## Cài đặt và chạy trên máy cá nhân

Cần **PHP 8.3 trở lên**, Composer, MySQL và Docker có Docker Compose. PHP cần bật `pdo_mysql` để kết nối MySQL. Trên Windows có thể dùng Laragon để chạy PHP và MySQL, cùng Docker Desktop để chạy các dịch vụ NoSQL.

### 1. Tải source và tạo cấu hình

Chạy trong PowerShell:

```powershell
git clone https://github.com/nguyenvankhai250605/QuanLyBanVeXeKhach_NoSQL_Nhom09.git
cd QuanLyBanVeXeKhach_NoSQL_Nhom09
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Trong `.env`, điền `DB_HOST`, `DB_PORT`, `DB_USERNAME` và `DB_PASSWORD` theo máy. Cấu hình mẫu dùng database `ve_xe_nosql_arango`. Khởi động MySQL và chạy [database/create_database.sql](database/create_database.sql) trong HeidiSQL, phpMyAdmin hoặc công cụ MySQL đang dùng.

### 2. Khởi tạo Laravel và các dịch vụ NoSQL

```powershell
php artisan key:generate
php artisan migrate
php artisan nosql:setup
docker compose up -d --build
php artisan nosql:status
```

Chạy `key:generate` khi cài mới với `APP_KEY` còn trống. Đợi cả bốn dịch vụ NoSQL báo `ok` rồi nạp dữ liệu demo và mở website:

```powershell
php artisan nosql:demo
php artisan serve
```

Mở [http://127.0.0.1:8000](http://127.0.0.1:8000). Mở thêm một Terminal trong thư mục dự án và chạy `php artisan schedule:work` để tác vụ giải phóng ghế hết hạn chạy theo lịch.

Dữ liệu demo tạo tài khoản và chuyến mẫu theo [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php). Có thể xem thông tin tài khoản thử trong seeder của bản clone. Khi chạy demo cục bộ, đặt `PAYMENT_ALLOW_SIMULATION=true` trong `.env` nếu muốn dùng thanh toán mô phỏng. VNPay Sandbox cần thông tin Merchant và cấu hình của môi trường thử.

## Thử các luồng chính

1. Mở trang chủ, chọn chuyến và ghế, đặt vé, thanh toán mô phỏng rồi mở danh sách vé của mình.
2. Dùng tài khoản nhân viên để mở danh sách hành khách và thử soát vé trên chuyến phù hợp.
3. Mở **Gợi ý hành trình**, thử tuyến **TP.Hồ Chí Minh → Đà Lạt**, cho phép một lần chuyển tuyến để xem gợi ý qua **Nha Trang**.
4. Dùng tài khoản quản trị để đối chiếu dữ liệu tại `/admin/network`, `/admin/nosql` và `/admin/activity`.

## Truy vấn và kiểm thử

- Lệnh minh họa nằm trong [scripts/](scripts), chia theo MongoDB, Redis, Cassandra và ArangoDB.
- Chạy `php artisan network:sync` để đồng bộ lại mạng lưới từ danh mục tuyến MySQL sang ArangoDB.
- Chạy `php artisan test` để kiểm thử Laravel. Bộ test dùng SQLite trong bộ nhớ, cần extension `pdo_sqlite`.
- Các ca kiểm thử của gateway nằm trong [nosql_gateway/tests/](nosql_gateway/tests).

## Vị trí mã nguồn

| Đường dẫn | Nội dung |
| --- | --- |
| [app/](app) | Controller, Service, Repository và Model. |
| [resources/views/](resources/views) | Giao diện Blade cho khách, nhân viên và quản trị. |
| [routes/](routes) | Route website và lệnh Artisan. |
| [database/](database) | Migration, seeder và script tạo database MySQL. |
| [nosql_gateway/](nosql_gateway) | Gateway FastAPI và lớp truy cập bốn hệ NoSQL. |
| [compose.yaml](compose.yaml) | Cấu hình Docker Compose cho gateway và bốn dịch vụ NoSQL. |
