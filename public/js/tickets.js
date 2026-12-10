document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-copy-ticket]').forEach(button => {
        button.addEventListener('click', async () => {
            const message = document.querySelector('[data-copy-feedback]');
            try {
                await navigator.clipboard.writeText(button.dataset.copyTicket);
                if (message) message.textContent = 'Đã sao chép mã vé ' + button.dataset.copyTicket + '.';
                button.textContent = 'Đã chép';
                setTimeout(() => button.textContent = 'Sao chép', 1800);
            } catch (error) {
                if (message) message.textContent = 'Bạn có thể bôi đen và sao chép mã vé đang hiển thị trên thẻ.';
            }
        });
    });
});
