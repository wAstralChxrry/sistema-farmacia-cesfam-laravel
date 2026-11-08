const warning = document.querySelector('[data-session-warning]');

if (warning) {
    const lifetime = Number(warning.dataset.lifetime) * 60_000;
    const warningAt = Math.max(0, lifetime - 60_000);
    const button = warning.querySelector('[data-session-continue]');
    const error = warning.querySelector('[data-session-error]');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const channel = 'BroadcastChannel' in window ? new BroadcastChannel('cesfam-session') : null;
    let lastActivity = Date.now();
    let pending = false;

    const renewed = (at) => {
        lastActivity = Math.max(lastActivity, at);
        warning.hidden = true;
        error.hidden = true;
    };

    channel?.addEventListener('message', (event) => {
        if (event.data?.type === 'renewed' && Number.isFinite(event.data.at)) renewed(event.data.at);
    });
    // Abrir una página autenticada también renueva la sesión del servidor.
    channel?.postMessage({ type: 'renewed', at: lastActivity });

    const renew = async () => {
        if (pending) return;
        pending = true;
        button.disabled = true;
        try {
            const response = await fetch(warning.dataset.keepAliveUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            });
            if (response.status === 401 || response.status === 419) {
                window.location.assign(warning.dataset.loginUrl);
                return;
            }
            if (!response.ok) throw new Error('No se pudo renovar la sesión');
            const at = Date.now();
            renewed(at);
            channel?.postMessage({ type: 'renewed', at });
        } catch {
            error.hidden = false;
        } finally {
            pending = false;
            button.disabled = false;
        }
    };

    button.addEventListener('click', renew);
    for (const event of ['pointerdown', 'keydown', 'touchstart', 'wheel']) {
        document.addEventListener(event, () => {
            if (warning.hidden && Date.now() - lastActivity >= 10_000) renew();
        }, { passive: true });
    }

    setInterval(() => {
        const elapsed = Date.now() - lastActivity;
        if (elapsed >= lifetime) {
            window.location.assign(warning.dataset.loginUrl);
        } else if (elapsed >= warningAt) {
            warning.hidden = false;
        }
    }, 1000);
}
