document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    const toggle = document.getElementById('theme-toggle');
    const label = toggle?.querySelector('[data-theme-label]');
    function applyTheme(theme) {
        const dark = theme === 'dark';
        root.dataset.theme = dark ? 'dark' : 'light';
        root.dataset.bsTheme = root.dataset.theme;
        toggle?.setAttribute('aria-pressed', String(dark));
        toggle?.setAttribute('aria-label', dark ? 'Bật giao diện sáng' : 'Bật giao diện tối');
        if (label) label.textContent = dark ? 'Nền sáng' : 'Nền tối';
    }
    applyTheme(root.dataset.theme);
    toggle?.addEventListener('click', () => {
        applyTheme(root.dataset.theme === 'dark' ? 'light' : 'dark');
        try { localStorage.setItem('vexe-theme', root.dataset.theme); } catch (error) { /* Theme still works without storage. */ }
    });
    window.addEventListener('storage', event => {
        if (event.key === 'vexe-theme') applyTheme(event.newValue);
    });
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const topbar = document.getElementById('topbar');
    const main = document.getElementById('mainWrap');
    sidebarToggle?.addEventListener('click', () => {
        const collapsed = sidebar.classList.toggle('collapsed');
        topbar.style.left = collapsed ? '64px' : '240px';
        main.style.marginLeft = collapsed ? '64px' : '240px';
        sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const preview = document.querySelector('[data-reverse-preview]');
    if (!preview) return;
    const from = document.getElementById('diem_di');
    const to = document.getElementById('diem_den');
    const update = () => {
        preview.textContent = from.value.trim() && to.value.trim()
            ? 'Tuyến chiều về: ' + to.value.trim() + ' → ' + from.value.trim() + '. '
            : 'Chiều về sẽ đảo điểm đi và điểm đến. ';
    };
    from.addEventListener('input', update);
    to.addEventListener('input', update);
    update();
});
