import test from 'node:test';
import assert from 'node:assert/strict';
import { acquireQueue, deliveryState, queueEvent, revokeQueue } from '../../resources/js/warga/sync-queue.js';

const id = '550e8400-e29b-41d4-a716-446655440000';
const visit = '550e8400-e29b-41d4-a716-446655440001';
const event = {event_id: id, visit_id: visit, device_id: 1, parameter: 'temperature', unit: '°C',
    value: 36.5, quality: 'VALID', measured_at: '2026-12-14T08:30:00+07:00'};

test('sync accepts only bounded synthetic event shape in the active Visit', () => {
    const queued = queueEvent(JSON.stringify(event), visit);
    const body = JSON.parse(queued.body);
    assert.equal(queued.id, id);
    assert.equal(body.original_at, event.measured_at);
    assert.deepEqual(body.payload, event);
    assert.throws(() => queueEvent(JSON.stringify(event), id));
    assert.throws(() => queueEvent(JSON.stringify({...event, credential: 'marker'}), visit));
    assert.throws(() => queueEvent(JSON.stringify({...event, value: null}), visit));
    assert.throws(() => queueEvent(JSON.stringify(event).replace('36.5', '36.50001'), visit));
    assert.throws(() => queueEvent(JSON.stringify(event).replace('36.5', '35,"value":36.5'), visit));
});

test('sync only clears payload after an authoritative matching acknowledgement', () => {
    assert.equal(deliveryState(200, {data: {event_id: id, status: 'SYNCED'}}, id), 'unknown');
    const data = {event_id: id, status: 'SYNCED', original_at: event.measured_at, received_at: event.measured_at};
    assert.equal(deliveryState(200, {data}, id), 'ack');
    assert.equal(deliveryState(200, {data}, visit), 'unknown');
    assert.equal(deliveryState(409, null, id), 'rejected');
    assert.equal(deliveryState(403, null, id), 'rejected');
    assert.equal(deliveryState(503, null, id), 'unknown');
});

test('ownership tombstone prevents delayed initialization after invalidation', () => {
    const cleared = revokeQueue(undefined, 'scope-a', null, 'revoked-a');
    assert.throws(() => acquireQueue(cleared, undefined, {lease: null}, 'owner-a', 'scope-a', 100, 'late-a', 0));
    assert.deepEqual(cleared, {scope: 'scope-a', lease: 'revoked-a'});
});

test('ownership changes serialize and stale cleanup preserves the newer lease', () => {
    const old = acquireQueue(null, undefined, {lease: null}, 'owner-a', 'scope-a', 100, 'lease-a', 0);
    const newer = acquireQueue(old, undefined, {lease: 'lease-a'}, 'owner-b', 'scope-b', 100, 'lease-b', 1);
    assert.throws(() => acquireQueue(newer, undefined, {lease: 'lease-a'}, 'owner-a', 'scope-a', 100, 'late-a', 2));
    assert.equal(revokeQueue(newer, 'scope-a', null, 'discard'), newer);
    assert.equal(revokeQueue(newer, 'scope-a', 'lease-a', 'discard'), newer);
    assert.equal(revokeQueue(newer, 'scope-b', 'lease-a', 'discard'), newer);
    assert.deepEqual(revokeQueue(newer, 'scope-b', 'lease-b', 'discard'), {scope: 'scope-b', lease: 'discard'});
});

test('a lifecycle change blocks pending acquisition even when another scope owns the row', () => {
    const newer = acquireQueue(null, undefined, {lease: null}, 'owner-b', 'scope-b', 100, 'lease-b', 0);
    const same = revokeQueue(newer, 'scope-a', null, 'revoked-a');
    assert.equal(same, newer);
    assert.throws(() => acquireQueue(same, 'boundary-after-logout', {lease: 'lease-b'}, 'owner-a', 'scope-a', 100, 'late-a', 1));
});
