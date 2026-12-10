document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-checkout-form]');
    if (!form) return;
    const summary = form.querySelector('[data-selected-method]');
    const button=form.querySelector('[data-checkout-submit]');
    const update = () => {
        const selected = form.querySelector('input[name="provider"]:checked');
        if (summary && selected) summary.textContent = selected.dataset.methodName;
        if(button && selected && form.dataset.submitting!=='true') button.textContent=selected.value==='VNPAY'?'Tiếp tục đến VNPAY Sandbox →':'Xác nhận thanh toán nội bộ →';
    };
    form.addEventListener('change', update);
    update();
    form.addEventListener('submit', event => {
        if (form.dataset.submitting === 'true') { event.preventDefault(); return; }
        form.dataset.submitting = 'true';
        const button = form.querySelector('[data-checkout-submit]');
        if (button) { button.disabled = true; button.textContent = 'Đang xử lý…'; }
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        delete form.dataset.submitting;
        const button = form.querySelector('[data-checkout-submit]');
        if (button) button.disabled = false;
        update();
    });
});
