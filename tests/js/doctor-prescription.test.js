import assert from 'node:assert/strict';
import test from 'node:test';
import { prescriptionActions } from '../../resources/js/warga/doctor-workflow.js';

const current = {
    current_doctor_id: 7,
    review: {id: 'review-2', status: 'COMPLETED', doctor_user_id: 7},
};
const staleDraft = {id: 'draft-1', doctor_review_id: 'review-1', doctor_user_id: 7};
const issued = {id: 'issued-1', doctor_review_id: 'review-1', doctor_user_id: 7};

test('stale drafts can only be cancelled with their actual review association', () => {
    const actions = prescriptionActions({...current, draft_prescription: staleDraft, has_unresolved_prescription: true});
    assert.deepEqual(actions, {
        DRAFT: null, CORRECT: null, ISSUE: null,
        CANCEL: {review_id: 'review-1', prescription_id: 'draft-1'},
    });
    assert.deepEqual(prescriptionActions(current).DRAFT, {review_id: 'review-2'});
});

test('correction uses the latest review while historical cancellation keeps the original link', () => {
    const actions = prescriptionActions({...current, prescription: issued});
    assert.deepEqual(actions.CORRECT, {review_id: 'review-2', prescription_id: 'issued-1'});
    assert.deepEqual(actions.CANCEL, {review_id: 'review-1', prescription_id: 'issued-1'});
    assert.equal(prescriptionActions({...current, review: {...current.review, status: 'IN_REVIEW'}, prescription: issued}).CORRECT, null);
});

test('issuance uses the current draft linked to the latest completed review', () => {
    const actions = prescriptionActions({...current, has_unresolved_prescription: true,
        draft_prescription: {...staleDraft, doctor_review_id:'review-2'}});
    assert.deepEqual(actions.ISSUE, {review_id:'review-2', prescription_id:'draft-1'});
    assert.equal(prescriptionActions({...current, review: {...current.review, doctor_user_id: 8}}).DRAFT, null);
});
