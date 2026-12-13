/* AI assistance ~10% · Student work ~90%. AI assisted with UI polish and motion enhancements for the cargo picker. */
(() => {
    'use strict';
    const picker = document.querySelector('.cargo-picker');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const isPaused = () => reducedMotion.matches || document.body.classList.contains('paused');

    if (picker) {
        const choices = Array.from(picker.querySelectorAll('.load-radio'));
        const display = picker.querySelector('.yard-display');
        picker.addEventListener('change', (event) => {
            if (!choices.includes(event.target)) return;
            display.querySelectorAll('.pull-in').forEach((item) => item.classList.remove('pull-in'));
            if (!isPaused()) document.getElementById(event.target.getAttribute('aria-controls')).classList.add('pull-in');
        });
        // A horizontal swipe on the picture is optional. Vertical scroll and pinch zoom stay native.
        let start = null;
        display.addEventListener('touchstart', event => {
            start = event.touches.length === 1 && event.target.closest('.yard-art') ? event.touches[0] : null;
        }, {passive:true});
        display.addEventListener('touchcancel', () => { start = null; });
        display.addEventListener('touchend', event => {
            if (!start || event.touches.length) return;
            const dx = event.changedTouches[0].clientX - start.clientX;
            const dy = event.changedTouches[0].clientY - start.clientY;
            start = null;
            if (Math.abs(dx) < 46 || Math.abs(dx) < 1.5 * Math.abs(dy)) return;
            const index = choices.findIndex(choice => choice.checked);
            choices[(index + (dx < 0 ? 1 : -1) + choices.length) % choices.length].click();
        }, {passive:true});
    }

    const estFrom = document.getElementById('est-from');
    const estTo = document.getElementById('est-to');
    const estTruck = document.getElementById('est-truck');
    const estPrice = document.getElementById('est-price');
    const estMeta = document.getElementById('est-meta');
    const estCta = document.getElementById('est-cta');
    if (estFrom && estTo && estTruck && estPrice && estCta) {
        const updateEstimator = () => {
            const p1 = estFrom.selectedOptions[0]?.dataset.point?.split(',').map(Number);
            const p2 = estTo.selectedOptions[0]?.dataset.point?.split(',').map(Number);
            const opt = estTruck.selectedOptions[0];
            const base = Number(opt?.dataset.base || 850);
            const perKm = Number(opt?.dataset.km || 14);
            let roadKm = 25;
            if (p1 && p2 && estFrom.value !== estTo.value) {
                const r = Math.PI / 180;
                const h = Math.sin((p2[0] - p1[0]) * r / 2) ** 2 +
                    Math.cos(p1[0] * r) * Math.cos(p2[0] * r) * Math.sin((p2[1] - p1[1]) * r / 2) ** 2;
                const straightKm = 12742 * Math.asin(Math.min(1, Math.sqrt(h)));
                roadKm = Math.max(15, Math.round(straightKm * 1.25));
            }
            const low = Math.round((base + roadKm * perKm) / 50) * 50;
            estMeta.textContent = estFrom.value === estTo.value
                ? 'Local ' + estFrom.value + ' trip · fixed price'
                : '~' + roadKm + ' km road distance · fixed price';
            estPrice.textContent = 'GHS ' + low.toLocaleString();
            const url = new URL(estCta.href, location.href);
            url.searchParams.set('vehicle', estTruck.value);
            url.searchParams.set('pickup', estFrom.value);
            url.searchParams.set('destination', estTo.value);
            estCta.href = url.toString();
        };
        [estFrom, estTo, estTruck].forEach(el => el.addEventListener('change', updateEstimator));
        updateEstimator();
    }
// Map each scroll position to the visible road's coordinates. The rider is decorative.
    const lane = document.querySelector('.trip-lane');
    if (!lane) return;
    const rider = lane.querySelector('.trip-rider');
    const map = document.querySelector('.trip-map');
    const slim = matchMedia('(max-width:930px)');
    let progress = .1;
    let queued = false;

    function drive() {
        queued = false;
        const narrow = slim.matches;
        const rect = map.getBoundingClientRect();
        if (rect.top > innerHeight + 100 || rect.bottom < -100) return;
        if (!isPaused()) {
            const top = rect.top + scrollY;
            const start = Math.max(0, top - innerHeight * .84);
            const end = Math.min(document.documentElement.scrollHeight - innerHeight,
                top + rect.height * (narrow ? .94 : .81) - innerHeight * .40);
            const fraction = end > start ? (scrollY - start) / (end - start) : 0;
            progress = .094 + .812 * Math.max(0, Math.min(1, fraction));
        }
        const path = lane.querySelector(narrow ? '.trip-slim .trip-line' : '.trip-wide .trip-line');
        const box = path.ownerSVGElement.viewBox.baseVal;
        const distance = progress * path.getTotalLength();
        const pt = path.getPointAtLength(distance);
        rider.style.left = (pt.x / box.width * 100) + '%';
        rider.style.top = (pt.y / box.height * 100) + '%';
        if (!narrow) {
            const next = path.getPointAtLength(distance + 1);
            const angle = Math.atan2((next.y-pt.y) * lane.clientHeight / box.height,
                                     (next.x-pt.x) * lane.clientWidth / box.width);
            rider.style.setProperty('--slope', angle + 'rad');
        }
    }
    function scheduleDrive() {
        if (queued) return;
        queued = true;
        requestAnimationFrame(drive);
    }
    window.addEventListener('scroll', () => { if (!isPaused()) scheduleDrive(); }, {passive:true});
    window.addEventListener('resize', scheduleDrive);
    window.addEventListener('pageshow', scheduleDrive);
    document.querySelector('.motion')?.addEventListener('click', scheduleDrive);
    reducedMotion.addEventListener?.('change', scheduleDrive);
    if (document.fonts) document.fonts.ready.then(scheduleDrive);
    scheduleDrive();
})();
