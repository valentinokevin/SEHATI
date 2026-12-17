import test from 'node:test';
import assert from 'node:assert/strict';
import { createResultLoader } from '../../resources/js/warga/ews.js';

const first = '70b1bb21-48d9-4bbd-8dea-e830cad153eb';
const second = '7f00b883-f6c0-429b-9020-a7982888d2bb';

test('late result cannot replace a newer Visit', async () => {
    const pending = [];
    const rendered = [];
    const loader = createResultLoader(() => new Promise(resolve => pending.push(resolve)),
        data => rendered.push(data), () => {});
    const slow = loader.load(first);
    const fast = loader.load(second);
    pending[1]({ data: { visit_id: second, level: 'GREEN' } });
    await fast;
    pending[0]({ data: { visit_id: first, level: 'RED' } });
    await slow;
    assert.deepEqual(rendered, [{ visit_id: second, level: 'GREEN' }]);
});

test('clearing result state cancels a request and rejects the late response', async () => {
    let resolve;
    let signal;
    const seen = [];
    const loader = createResultLoader((_, options) => new Promise(res => {
        resolve = res;
        signal = options.signal;
    }), data => seen.push(data), () => {});
    const result = loader.load(first);
    loader.clear();
    assert.ok(signal.aborted);
    resolve({ data: { visit_id: first, level: 'RED' } });
    await result;
    assert.deepEqual(seen, []);
});

test('an unrelated revision is never presented as the selected revision', async () => {
    const seen = [];
    const loader = createResultLoader(async () => ({ data: { visit_id: first, revision: 3, level: 'GREEN' } }),
        data => seen.push(data), () => {});
    await loader.load(first, 2);
    assert.deepEqual(seen, [null]);
});
