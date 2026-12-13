import assert from 'node:assert/strict';
import test from 'node:test';
import { displayDate, isoDate } from '../../resources/js/dates.js';

test('reads DD/MM/YYYY in the usual ways', () => {
    assert.equal(isoDate('05/12/2026'), '2026-12-05');
    assert.equal(isoDate('5/12/2026'), '2026-12-05');
    assert.equal(isoDate(' 05-12-2026 '), '2026-12-05');
    assert.equal(isoDate('05.12.2026'), '2026-12-05');
    assert.equal(isoDate('05122026'), '2026-12-05');
    assert.equal(isoDate('29/02/2028'), '2028-02-29');
});

test('rejects dates that do not exist or are incomplete', () => {
    for (const text of ['', '31/02/2026', '29/02/2027', '00/12/2026', '12/13/2026', '05/12/26', '2026-12-05', 'abc']) {
        assert.equal(isoDate(text), '', text);
    }
});

test('shows stored dates as DD/MM/YYYY', () => {
    assert.equal(displayDate('2026-12-05'), '05/12/2026');
    assert.equal(displayDate(''), '');
    assert.equal(displayDate(null), '');
});
