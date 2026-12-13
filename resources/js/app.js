import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import { displayDate, isoDate } from './dates';

/**
 * Amount field that shows Indonesian thousand separators (1.500.000,50)
 * while submitting a plain number (1500000.50) through a hidden input.
 */
Alpine.data('moneyInput', (initial = '') => ({
    raw: initial === null || initial === '' ? '' : String(Number(initial)),

    get display() {
        if (this.raw === '') return '';
        const [whole, fraction] = this.raw.split('.');
        const grouped = whole === '' ? '0' : Number(whole).toLocaleString('id-ID');
        return fraction === undefined ? grouped : `${grouped},${fraction}`;
    },

    update(event) {
        const typed = event.target.value.replace(/[^\d,]/g, '');
        const [whole, ...rest] = typed.split(',');
        const fraction = rest.join('').slice(0, 2);
        this.raw = whole.replace(/^0+(?=\d)/, '') + (typed.includes(',') ? `.${fraction}` : '');
        event.target.value = this.display;
    },
}));

/** Date field shown as DD/MM/YYYY whatever the browser's locale; submits Y-m-d. */
Alpine.data('dateInput', (initial = '', min = null, max = null) => ({
    raw: initial,
    display: displayDate(initial),

    type(text) {
        this.display = text;
        this.raw = isoDate(text);
        this.check();
    },

    tidy() {
        if (this.raw) this.display = displayDate(this.raw);
    },

    pick(iso) {
        this.raw = iso;
        this.display = displayDate(iso);
        this.check();
    },

    openPicker() {
        try {
            this.$refs.picker.showPicker();
        } catch {
            this.$refs.text.focus(); // shortcut: browsers without showPicker() (pre-2022) fall back to typing
        }
    },

    check() {
        let message = '';
        if (this.display.trim() !== '' && this.raw === '') message = 'Enter a date as DD/MM/YYYY, for example 05/12/2026.';
        else if (this.raw && min && this.raw < min) message = `Choose a date on or after ${displayDate(min)}.`;
        else if (this.raw && max && this.raw > max) message = `Choose a date on or before ${displayDate(max)}.`;
        this.$refs.text.setCustomValidity(message);
    },
}));

Alpine.plugin(focus);
window.Alpine = Alpine;
Alpine.start();

// Chart.js is large: load it only on pages that have a chart.
if (document.querySelector('canvas[data-chart]')) {
    import('./charts').then(({ renderCharts }) => renderCharts());
}
