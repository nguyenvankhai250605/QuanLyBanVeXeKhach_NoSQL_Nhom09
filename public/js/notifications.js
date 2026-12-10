document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-flash-notice]').forEach(notice => {
        let timer;
        const dismiss = () => {
            clearTimeout(timer);
            notice.classList.add('is-leaving');
            setTimeout(() => {
                const stack = notice.parentElement;
                notice.remove();
                if (stack && !stack.children.length) stack.remove();
            }, 230);
        };
        notice.querySelector('[data-flash-close]')?.addEventListener('click', dismiss, {once:true});
        timer = setTimeout(dismiss, 3000);
    });
});
