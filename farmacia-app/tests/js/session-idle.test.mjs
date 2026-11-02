import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const source = readFileSync(new URL('../../resources/js/session-idle.js', import.meta.url), 'utf8');

function sessionHarness(response = { ok: true, status: 204 }) {
    let now = 0;
    let tick;
    let destination;
    let click;
    let requests = 0;
    const listeners = {};
    const messages = [];
    let receiveMessage;
    class BroadcastChannel {
        addEventListener(_, callback) { receiveMessage = callback; }
        postMessage(message) { messages.push(message); }
    }
    const button = { disabled: false, addEventListener: (_, callback) => { click = callback; } };
    const error = { hidden: true };
    const warning = {
        hidden: true,
        dataset: { lifetime: '15', keepAliveUrl: '/session/keep-alive', loginUrl: '/login' },
        querySelector: (selector) => selector === '[data-session-continue]' ? button : error,
    };
    const document = {
        querySelector: (selector) => selector === '[data-session-warning]' ? warning : { content: 'csrf' },
        addEventListener: (event, callback) => { listeners[event] = callback; },
    };
    const window = { BroadcastChannel, location: { assign: (url) => { destination = url; } } };

    runInNewContext(source, {
        document,
        window,
        Date: { now: () => now },
        setInterval: (callback) => { tick = callback; },
        fetch: async () => { requests++; return response; },
        BroadcastChannel,
    });

    return {
        warning,
        error,
        button,
        advance: (minutes) => { now += minutes * 60_000; tick(); },
        click: () => click(),
        destination: () => destination,
        requests: () => requests,
        trigger: (event) => listeners[event](),
        messages,
        receive: (message) => receiveMessage({ data: message }),
    };
}

test('avisa al minuto 14 y continuar renueva la sesión', async () => {
    const session = sessionHarness();
    session.advance(14);
    assert.equal(session.warning.hidden, false);
    await session.click();
    assert.equal(session.requests(), 1);
    assert.equal(session.warning.hidden, true);
    session.advance(14);
    assert.equal(session.warning.hidden, false);
});

test('desplazar la página renueva la sesión', async () => {
    const session = sessionHarness();
    session.advance(1);
    session.trigger('wheel');
    await new Promise((resolve) => setImmediate(resolve));
    assert.equal(session.requests(), 1);
    session.advance(13);
    assert.equal(session.warning.hidden, true);
});

test('una pestaña informa su carga y recibe la actividad de otra', () => {
    const session = sessionHarness();
    assert.equal(session.messages[0].type, 'renewed');
    session.advance(13);
    session.receive({ type: 'renewed', at: 13 * 60_000 });
    session.advance(1);
    assert.equal(session.warning.hidden, true);
    session.advance(13);
    assert.equal(session.warning.hidden, false);
});

test('redirige al inicio de sesión tras 15 minutos sin actividad', () => {
    const session = sessionHarness();
    session.advance(15);
    assert.equal(session.destination(), '/login');
});

test('muestra un error si el servidor no renueva la sesión', async () => {
    const session = sessionHarness({ ok: false, status: 500 });
    session.advance(14);
    await session.click();
    assert.equal(session.warning.hidden, false);
    assert.equal(session.error.hidden, false);
    assert.equal(session.button.disabled, false);
});
