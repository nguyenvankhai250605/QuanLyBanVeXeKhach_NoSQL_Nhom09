document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-trip-search]');
    const data = document.getElementById('trip-destinations');
    if (!form || !data) return;
    let destinations;
    try { destinations = JSON.parse(data.textContent); } catch (error) { return; }
    const from = form.querySelector('[data-search-from]');
    const to = form.querySelector('[data-search-to]');
    from.addEventListener('change', () => {
        const values = Object.prototype.hasOwnProperty.call(destinations, from.value) ? destinations[from.value] : [];
        to.replaceChildren(new Option(from.value ? 'Tất cả điểm đến' : 'Chọn điểm đi trước', ''));
        values.forEach(value => to.add(new Option(value, value)));
        to.disabled = !from.value;
    });
});
