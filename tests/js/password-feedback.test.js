import assert from 'node:assert/strict';
import test from 'node:test';
import { getPasswordFeedback } from '../../resources/js/password-feedback.js';

test('shows neutral guidance when both password fields are empty', () => {
    assert.deepEqual(getPasswordFeedback('', ''), {
        length: { message: 'Minimal 12 karakter.', tone: 'text-text-muted' },
        match: { message: 'Masukkan ulang kata sandi untuk memastikan.', tone: 'text-text-muted' },
        passwordInvalid: false,
        confirmationInvalid: false,
    });
});

test('reports matching passwords that are still shorter than 12 characters', () => {
    const feedback = getPasswordFeedback('abc😀', 'abc😀');

    assert.equal(feedback.length.message, 'Masih kurang 8 karakter (4/12).');
    assert.equal(feedback.match.message, 'Sudah sama, tetapi kata sandi awal masih kurang dari 12 karakter.');
    assert.equal(feedback.passwordInvalid, true);
    assert.equal(feedback.confirmationInvalid, false);
});

test('reports a mismatched confirmation even when the password meets the minimum', () => {
    const feedback = getPasswordFeedback('Secure pass 123', 'Secure pass 124');

    assert.equal(feedback.length.message, 'Panjang kata sandi sudah memenuhi syarat.');
    assert.equal(feedback.match.message, 'Konfirmasi belum sama dengan kata sandi awal.');
    assert.equal(feedback.passwordInvalid, false);
    assert.equal(feedback.confirmationInvalid, true);
});

test('confirms matching passwords once the minimum length is met', () => {
    const feedback = getPasswordFeedback('Secure pass 123', 'Secure pass 123');

    assert.equal(feedback.length.tone, 'text-success-text');
    assert.equal(feedback.match.message, 'Kata sandi dan konfirmasi sudah sama.');
    assert.equal(feedback.match.tone, 'text-success-text');
    assert.equal(feedback.passwordInvalid, false);
    assert.equal(feedback.confirmationInvalid, false);
});
