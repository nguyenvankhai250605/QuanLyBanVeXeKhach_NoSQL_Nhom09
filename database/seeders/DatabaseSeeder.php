<?php

namespace Database\Seeders;

use App\Models\Ghe;
use App\Models\LichChay;
use App\Models\News;
use App\Models\NguoiDung;
use App\Models\Tuyen;
use App\Models\Xe;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['admin@vexe.local', 'Quản trị viên', 'Admin', 'Admin@123'],
            ['staff@vexe.local', 'Nhân viên bán vé', 'Staff', 'Staff@123'],
            ['khach@vexe.local', 'Khách hàng mẫu', 'Guest', 'Khach@123'],
        ] as [$email,$name,$role,$password]) {
            NguoiDung::firstOrCreate(['email' => $email], ['ho_ten' => $name, 'phone' => '0900000000', 'role' => $role, 'password' => $password, 'is_active' => true]);
        }
        $routes = [['Hà Nội', 'Hải Phòng', 120, 150, 120000], ['Hà Nội', 'Đà Nẵng', 760, 900, 450000], ['Hà Nội', 'Lào Cai', 300, 360, 250000], ['Đà Nẵng', 'Huế', 100, 120, 100000], ['TP.Hồ Chí Minh', 'Cần Thơ', 170, 180, 180000], ['TP.Hồ Chí Minh', 'Nha Trang', 430, 480, 300000], ['Nha Trang', 'Đà Lạt', 140, 180, 150000], ['Huế', 'Quảng Bình', 160, 180, 160000], ['Vũng Tàu', 'TP.Hồ Chí Minh', 100, 120, 140000], ['Hải Phòng', 'Quảng Ninh', 70, 90, 90000]];
        $buses = [['51A-12345', 'Giường Nằm', 'Giường', 2, 40], ['51B-67890', 'Trường Hải', 'Ghế', 1, 30], ['43C-11223', 'Hyundai', 'Giường', 2, 34], ['43D-44556', 'Universe', 'Ghế', 1, 28], ['60F-77889', 'Ford', 'Ghế', 1, 16], ['49G-99112', 'Trường Hải', 'Giường', 2, 36], ['30H-22334', 'Kia', 'Ghế', 1, 29], ['30K-55667', 'Hyundai', 'Giường', 2, 38], ['72L-88990', 'Thaco', 'Ghế', 1, 20], ['72M-11224', 'Universe', 'Giường', 2, 40]];
        foreach ($routes as $i => [$from,$to,$distance,$duration,$price]) {
            $r = Tuyen::firstOrCreate(['diem_di' => $from, 'diem_den' => $to], ['khoang_cach_km' => $distance, 'thoi_gian_du_kien_ph' => $duration, 'is_active' => true]);
            [$plate,$brand,$type,$floors,$count] = $buses[$i];
            $bus = Xe::firstOrCreate(['bien_so' => $plate], ['hang_xe' => $brand, 'loai_xe' => $type, 'so_tang' => $floors, 'so_ghe' => $count, 'is_active' => true]);
            $perFloor = (int) ceil($count / $floors);
            for ($n = 0; $n < $count; $n++) {
                $floor = (int) floor($n / $perFloor) + 1;
                $code = chr(64 + $floor).str_pad((string) (($n % $perFloor) + 1), 2, '0', STR_PAD_LEFT);
                Ghe::firstOrCreate(['xe_id' => $bus->id, 'so_ghe' => $code], ['tang' => $floor, 'hang' => intdiv($n % $perFloor, 4) + 1, 'cot' => ($n % $perFloor) % 4 + 1]);
            }
            for ($day = 1; $day <= 14; $day++) {
                LichChay::firstOrCreate(['xe_id' => $bus->id, 'ngay_khoi_hanh' => today()->addDays($day)->format('Y-m-d'), 'gio_khoi_hanh' => sprintf('%02d:00:00', 7 + ($i % 10))], ['tuyen_id' => $r->id, 'gia_ve' => $price, 'trang_thai' => 'Open', 'ket_thuc_at' => today()->addDays($day)->setHour(7 + ($i % 10))->addMinutes($duration)]);
            }
        }
        foreach ([
            ['Khám phá những cung đường Việt Nam', 'Lên kế hoạch cho hành trình tiếp theo.', 'images/Nui.jpg', "Mỗi chuyến đi là cơ hội khám phá một vùng đất mới.\nHãy kiểm tra giờ khởi hành và có mặt tại điểm đón sớm trước chuyến đi."],
            ['Kinh nghiệm đi xe khách đường dài', 'Chuẩn bị hành lý và lựa chọn chuyến đi phù hợp.', 'images/nui2.jpg', "Mang theo giấy tờ cần thiết, nước uống và hành lý gọn nhẹ.\nLưu mã vé sau khi hoàn tất đặt vé để tiện tra cứu."],
            ['Chọn ghế và quản lý vé trực tuyến', 'Theo dõi chuyến đi ngay trên website.', 'images/nui3.jpg', "Chọn chuyến, xem sơ đồ ghế và xác nhận thông tin đặt vé.\nBạn có thể xem lại đơn trong mục Vé của tôi."],
        ] as [$title,$subtitle,$image,$content]) {
            News::firstOrCreate(['title' => $title], ['subtitle' => $subtitle, 'image_url' => $image, 'content' => $content]);
        }
    }
}
