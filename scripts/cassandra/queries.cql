-- Thay user_id/tháng theo kết quả lệnh php artisan nosql:demo.
SELECT * FROM vexe_logs.user_activity_logs
WHERE user_id = 3 AND year_month = '2026-10' LIMIT 200;
SELECT * FROM vexe_logs.user_activity_logs
WHERE user_id = 3 AND year_month = '2026-10'
AND event_time >= '2026-10-01T00:00:00+07:00'
AND event_time < '2026-11-01T00:00:00+07:00' LIMIT 200;
-- Không dùng ALLOW FILTERING. event_id phân biệt sự kiện cùng thời điểm.
