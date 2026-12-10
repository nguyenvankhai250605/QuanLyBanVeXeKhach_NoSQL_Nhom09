document.addEventListener('DOMContentLoaded', () => {
 const root = document.querySelector('[data-vnpay-result]'); if (!root) return;
 const title = root.querySelector('[data-result-title]'), message = root.querySelector('[data-result-message]'), button = root.querySelector('[data-check-status]');
 let busy = false, count = 0, timer;
 const states = {
  Refunded: ['Đã hoàn tiền', 'VNPay đã xác nhận giao dịch hoàn tiền. Bạn có thể xem lại đơn tại Vé của tôi.'],
  Failed: ['Thanh toán chưa thành công', 'VNPay xác nhận giao dịch chưa thành công. Nếu bạn đã thanh toán, hãy liên hệ quản trị viên trước khi thử lại.'],
  Cancelled: ['Đơn đặt vé đã hủy', 'Đơn đã hủy. Nếu giao dịch đã thanh toán, hãy kiểm tra trực tiếp VNPay để ghi nhận đối soát.'],
  Expired: ['Yêu cầu thanh toán đã hết hạn', 'Nếu đã thanh toán tại VNPay, bấm Kiểm tra lại để xác minh trước khi trả lần nữa.'],
  Review: ['Giao dịch cần kiểm tra', 'Thanh toán đã được ghi nhận. Đơn cần được kiểm tra trước khi phát hành vé. Vui lòng liên hệ quản trị viên để được hỗ trợ.']
 };
 function show(d) {
  if (d.state === 'Succeeded' && d.success_url) { location.replace(d.success_url); return; }
  if (states[d.state]) { [title.textContent, message.textContent] = states[d.state]; clearInterval(timer); }
  else { title.textContent = 'Đang chờ xác nhận'; message.textContent = 'Đơn chưa được xác nhận thanh toán. Bạn chưa cần thanh toán lại.'; }
  if (d.message && d.state !== 'Review') message.textContent = d.message;
 }
 async function check(query = false) {
  if (busy) return; busy = true; button.disabled = true;
  try {
   const options = { headers: { Accept: 'application/json' }, cache: 'no-store' };
   if (query) { options.method = 'POST'; options.headers['X-CSRF-TOKEN'] = root.dataset.csrf; title.textContent = 'Đang truy vấn VNPay'; }
   const r = await fetch(query ? root.dataset.queryUrl : root.dataset.statusUrl, options);
   const d = await r.json();
   if (!r.ok) {
    clearInterval(timer); title.textContent = 'Chưa xác nhận được thanh toán';
    message.textContent = d.errors?.payment?.[0] || (r.status === 429 ? 'Bạn kiểm tra quá nhiều lần. Hãy đợi một phút rồi thử lại.' : 'Không kiểm tra được kết quả. Hãy kiểm tra kết nối hoặc đăng nhập lại.'); return;
   }
   show(d);
   if (++count >= 40) clearInterval(timer);
  } catch { clearInterval(timer); title.textContent = 'Chưa kiểm tra được kết quả'; message.textContent = 'Kiểm tra kết nối rồi thử lại. Không thanh toán lại khi chưa rõ kết quả.'; }
  finally { busy = false; button.disabled = false; }
 }
 button.addEventListener('click', () => check(true));
 timer = setInterval(() => check(false), 3000);
 check(false);
});
