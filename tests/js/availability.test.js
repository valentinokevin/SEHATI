import assert from 'node:assert/strict';
import test from 'node:test';
import { createAvailabilityLoader } from '../../resources/js/warga/availability.js';

const turn = () => new Promise(resolve => setImmediate(resolve));

test('availability discards stale date and session responses', async () => {
    const pending = [];
    const rendered = [];
    const loader = createAvailabilityLoader(async url => {
        if (url.endsWith('/context')) return {data: {visit_id: 'owned'}};
        return new Promise(resolve => pending.push({url, resolve}));
    }, (...args) => rendered.push(args));
    const old = loader.load('2026-12-15', false);
    await turn();
    const latest = loader.load('2026-12-16', false);
    await turn();
    assert.match(pending[1].url, /visit_id=owned&date=2026-12-16$/);
    pending[1].resolve({data: {date: '2026-12-16', slots: []}});
    await latest;
    pending[0].resolve({data: {date: '2026-12-15', slots: []}});
    await old;
    assert.equal(rendered.at(-1)[0].date, '2026-12-16');

    const inFlight = loader.load('2026-12-17', false);
    await turn();
    loader.clear('Context cleared');
    pending[2].resolve({data: {date: '2026-12-17', slots: []}});
    await inFlight;
    assert.deepEqual(rendered.at(-1), [null, 'Context cleared']);
});

test('failed reads and a missing Visit render no offered slots', async () => {
    const rendered = [];
    const loader = createAvailabilityLoader(async url => {
        if (url.endsWith('/context')) return {data: {visit_id: null}};
        throw new Error('No access');
    }, (...args) => rendered.push(args));
    await loader.load('2026-12-15', false);
    assert.deepEqual(rendered.at(-1), [null, 'Belum ada pemeriksaan aktif.']);
    await loader.load('2026-12-15', true);
    assert.deepEqual(rendered.at(-1), [null, 'Jadwal tidak dapat dimuat.']);
});
