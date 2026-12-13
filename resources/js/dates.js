/** "2026-12-05" → "05/12/2026". */
export const displayDate = (iso) => (iso ? iso.split('-').reverse().join('/') : '');

/** "5/12/2026", "05-12-2026" or "05122026" → "2026-12-05"; '' when it is not a real date. */
export const isoDate = (text) => {
    const t = text.trim();
    const m = t.match(/^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$/) || t.match(/^(\d{2})(\d{2})(\d{4})$/);
    if (!m) return '';
    const [day, month, year] = m.slice(1).map(Number);
    const date = new Date(Date.UTC(year, month - 1, day));
    const real = date.getUTCFullYear() === year && date.getUTCMonth() === month - 1 && date.getUTCDate() === day;
    return real ? date.toISOString().slice(0, 10) : '';
};
