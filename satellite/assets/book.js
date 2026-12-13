/* AI assistance ~10% · Student work ~90%. Live order summary for the checkout page. The server recalculates the price on submit. */
(() => {
    'use strict';
    const form = document.getElementById('book-form');
    if (!form) return;
    const from = document.getElementById('b-from'), to = document.getElementById('b-to');
    const weight = document.getElementById('b-weight'), unit = document.getElementById('b-unit');
    const warn = document.getElementById('b-warn'), submit = document.getElementById('b-submit');
    const out = {truck: s('s-truck'), route: s('s-route'), km: s('s-km'), price: s('s-price')};
    function s(id) { return document.getElementById(id); }
    const pt = sel => sel.selectedOptions[0].dataset.point.split(',').map(Number);
    function km() {
        if (from.value === to.value) return 25;
        const [a, b] = [pt(from), pt(to)], r = Math.PI / 180;
        const h = Math.sin((b[0]-a[0])*r/2)**2 + Math.cos(a[0]*r)*Math.cos(b[0]*r)*Math.sin((b[1]-a[1])*r/2)**2;
        return Math.max(15, Math.round(12742 * Math.asin(Math.min(1, Math.sqrt(h))) * 1.25));
    }
    function update() {
        const truck = form.querySelector('input[name=vehicle]:checked');
        const d = km();
        const price = Math.round((Number(truck.dataset.base) + d * Number(truck.dataset.km)) / 50) * 50;
        out.truck.textContent = truck.value;
        out.route.textContent = from.value + ' → ' + to.value;
        out.km.textContent = '~' + d + ' km';
        out.price.textContent = 'GHS ' + price.toLocaleString('en-GH');
        const t = Number(weight.value || 0) / (unit.value === 'kg' ? 1000 : 1);
        const over = t > Number(truck.dataset.max);
        warn.hidden = !over;
        warn.textContent = over ? truck.value + ' carries up to ' + truck.dataset.max + ' tonnes. Choose a larger truck.' : '';
        submit.disabled = over;
    }
    form.addEventListener('change', update);
    weight.addEventListener('input', update);
    update();
})();
