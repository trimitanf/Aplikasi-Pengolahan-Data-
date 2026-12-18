import test from 'node:test';
import assert from 'node:assert/strict';
import { createEvaluationRow } from '../../resources/js/modules/penandaan/evaluation-row.js';

test('autosave tracks requests, hides completed rows and restores failed selections', async () => {
    const events = [];
    const row = createEvaluationRow({ tab: 'menunggu', id: '7' });
    row.$dispatch = (...args) => events.push(args);
    globalThis.document = { querySelector: () => ({ content: 'token' }) };
    globalThis.fetch = async () => ({ ok: true, json: async () => ({ selesai: true }) });
    await row.persist({ hasil_evaluasi: 1 });
    assert.equal(row.visible, false);
    assert.deepEqual(events, [['save-start'], ['row-hidden', 7], ['save-end']]);
    globalThis.fetch = async () => ({ ok: false, status: 419 });
    const select = { name: 'hasil_evaluasi', value: '2', dataset: { savedValue: '1' } };
    await row.saveChoice(select);
    assert.equal(select.value, '1');
    assert.equal(row.saving, false);
    assert.match(row.error, /Sesi/);
});
