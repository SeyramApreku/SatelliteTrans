/* AI assistance ~10% · Student work ~90%. Progressive enhancement. The server independently validates every submission. */
'use strict';

const toggle = document.querySelector('.toggle');
const nav = document.querySelector('#main-nav');
toggle.addEventListener('click', () => {
    toggle.setAttribute('aria-expanded', String(nav.classList.toggle('open')));
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && nav.classList.contains('open')) {
        nav.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
    }
});
document.body.classList.add('enhanced');

const motion = document.querySelector('.motion');
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
if (motion) {
    motion.hidden = false;
    motion.addEventListener('click', () => {
        const paused = document.body.classList.toggle('paused');
        motion.setAttribute('aria-label', paused ? 'Play animation' : 'Pause animation');
        updateJourney();
    });
}

const route = document.querySelector('.path-steps');
const traveller = document.querySelector('.traveller');
function updateJourney() {
    if (!route || reduced.matches || document.body.classList.contains('paused')) return;
    const mobile = window.matchMedia('(max-width:930px)').matches;
    const rect = route.getBoundingClientRect();
    const range = mobile ? rect.height : Math.min(innerHeight * 0.48, 350);
    const distance = (innerHeight * 0.87 - rect.top) / range;
    const progress = Math.max(0, Math.min(1, distance));
    traveller.style.left = mobile ? '' : progress * 100 + '%';
    traveller.style.top = mobile ? progress * 100 + '%' : '';
    route.querySelectorAll('.stop').forEach((stop, index) => {
        stop.classList.toggle('passed', index / 4 <= progress);
    });
}
if (route) {
    let queued = false;
    function onScroll() {
        if (queued) return;
        queued = true;
        requestAnimationFrame(() => {
            updateJourney();
            queued = false;
        });
    }
    window.addEventListener('scroll', onScroll, {passive:true});
    window.addEventListener('resize', onScroll);
    updateJourney();
}

const printButton = document.querySelector('#print');
if (printButton) {
    printButton.hidden = false;
    printButton.addEventListener('click', () => window.print());
}
const checkout = document.querySelector('.checkout-form');
if (checkout) {
    const button = checkout.querySelector('button');
    const caption = button.innerHTML;
    checkout.addEventListener('submit', () => {
        button.disabled = true;
        button.textContent = 'Opening Paystack…';
    });
    window.addEventListener('pageshow', () => {
        button.disabled = false;
        button.innerHTML = caption;
    });
}

function enableQuoteForm(form) {
    const sections = [...form.querySelectorAll('fieldset')];
    const stages = [...form.querySelectorAll('.wizard-stop')];
    const next = form.querySelector('#next');
    const previous = form.querySelector('#previous');
    const submit = form.querySelector('#send');
    const summary = form.querySelector('#summary');
    const fields = form.elements;
    let step = 0;

    function review() {
        const rows = [
            ['Pickup', fields.pickup.value], ['Pickup pin',fields.pickup_pin.value],
            ['Delivery',fields.destination.value], ['Delivery pin',fields.destination_pin.value],
            ['Direct distance',document.getElementById('as-the-crow-flies').textContent],
            ['Cargo',fields.category.value + ' · ' + fields.cargo.value],
            ['Weight',fields.weight.value + ' ' + fields.unit.value],
            ['Quantity',fields.quantity.value], ['Dimensions',fields.dimensions.value],
            ['Truck',fields.preference.value || 'Staff recommendation'],
            ['Pickup date',fields.pickup_date.value], ['Contact',fields.contact_name.value + ' · ' + fields.contact_phone.value],
            ['Instructions',fields.instructions.value]
        ];
        summary.replaceChildren();
        for (const [name,value] of rows) {
            if (!value) continue;
            const label = document.createElement('dt');
            const detail = document.createElement('dd');
            label.textContent = name;
            detail.textContent = value;
            summary.append(label,detail);
        }
        summary.hidden = false;
    }

    function show(index, focus = true) {
        step = index;
        sections.forEach((section, i) => section.hidden = i !== index);
        stages.forEach((stage, i) => {
            stage.classList.toggle('complete', i < index);
            if (i === index) stage.setAttribute('aria-current', 'step');
            else stage.removeAttribute('aria-current');
        });
        form.querySelector('.runner').style.left = (index * 25 + 12.5) + '%';
        if (index === 3) review();
        form.dispatchEvent(new Event('stepchange'));
        previous.hidden = index === 0;
        next.hidden = index === 3;
        submit.hidden = index !== 3;
        if (focus) sections[index].querySelector('legend').focus();
    }

    function valid(index) {
        if (index === 0) {
            form.dispatchEvent(new Event('checkroute'));
            const samePlace = fields.pickup.value.trim().toLowerCase() === fields.destination.value.trim().toLowerCase();
            fields.destination.setCustomValidity(samePlace ? 'Use different pickup and delivery locations.' : '');
        }
        for (const input of sections[index].querySelectorAll('input,textarea,select')) {
            if (!input.checkValidity()) {
                if (step !== index) show(index);
                input.reportValidity();
                return false;
            }
        }
        return true;
    }
    function advance() {
        if (step < 3 && valid(step)) show(step + 1);
    }
    previous.addEventListener('click', () => show(Math.max(0,step-1)));
    form.querySelectorAll('[data-edit-step]').forEach(button=>{
        button.hidden=false;
        button.addEventListener('click',()=>show(Number(button.dataset.editStep)));
    });
    next.addEventListener('click', advance);
    form.addEventListener('submit', event => {
        if (step < 3) {
            event.preventDefault();
            advance();
            return;
        }
        for (let i = 0; i < 3; i++) {
            if (!valid(i)) {
                event.preventDefault();
                return;
            }
        }
    });
    form.noValidate = true;
    form.querySelector('.wizard-track').hidden = false;
    show(0,false);
}
const quote = document.querySelector('#quote-form');
if (quote) enableQuoteForm(quote);
