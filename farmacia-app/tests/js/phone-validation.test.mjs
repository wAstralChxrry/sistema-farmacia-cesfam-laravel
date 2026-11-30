import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

function createPhoneInput() {
    const handlers = {};
    const input = {
        value: '',
        message: '',
        setCustomValidity(message) { this.message = message; },
        addEventListener(event, callback) { handlers[event] = callback; },
    };
    const document = { querySelectorAll: (selector) => selector === '[data-phone-input]' ? [input] : [] };
    runInNewContext(readFileSync(new URL('../../resources/js/form-validation.js', import.meta.url), 'utf8'), { document });
    return { input, type: (value) => { input.value = value; handlers.input(); } };
}

test('formatos de teléfono válidos y errores de digitación', () => {
    const { input, type } = createPhoneInput();
    type('912345678');
    assert.equal(input.value, '9 1234 5678');
    assert.equal(input.message, '');
    type('9 1234 abc8');
    assert.notEqual(input.message, '');
    type('8 1234 5678');
    assert.notEqual(input.message, '');
    type('9 1234 5678');
    assert.equal(input.message, '');
});
