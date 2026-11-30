function formatRut(value) {
    const clean = value.toUpperCase().replace(/[^0-9K]/g, '').slice(0, 9);
    if (clean.length < 2) return clean;
    const body = clean.slice(0, -1).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return `${body}-${clean.slice(-1)}`;
}

function validRut(value) {
    const clean = value.replace(/[.-]/g, '');
    if (!/^\d{7,8}[0-9K]$/.test(clean)) return false;
    let sum = 0;
    let factor = 2;
    for (let i = clean.length - 2; i >= 0; i--) {
        sum += Number(clean[i]) * factor;
        factor = factor === 7 ? 2 : factor + 1;
    }
    const digit = 11 - (sum % 11);
    return clean.at(-1) === (digit === 11 ? '0' : digit === 10 ? 'K' : String(digit));
}

document.querySelectorAll('[data-rut-input]').forEach((input) => {
    const validate = () => {
        input.setCustomValidity(input.value && !validRut(input.value) ? 'Ingresa un RUT válido.' : '');
    };
    const format = () => {
        const count = input.value.slice(0, input.selectionStart ?? input.value.length).replace(/[^0-9K]/gi, '').length;
        input.value = formatRut(input.value);
        let position = 0;
        let seen = 0;
        while (position < input.value.length && seen < count) {
            if (/[0-9K]/.test(input.value[position])) seen++;
            position++;
        }
        input.setSelectionRange(position, position);
        validate();
    };
    input.addEventListener('input', format);
    input.addEventListener('blur', validate);
    if (input.value) format();
});

document.querySelectorAll('[data-password-confirmation]').forEach((confirmation) => {
    const password = confirmation.form.querySelector('[name="password"]');
    const validate = () => confirmation.setCustomValidity(
        confirmation.value && confirmation.value !== password.value ? 'Las contraseñas no coinciden.' : '',
    );
    password.addEventListener('input', validate);
    confirmation.addEventListener('input', validate);
});

document.querySelectorAll('[data-phone-input]').forEach((input) => {
    const validate = () => input.setCustomValidity(
        input.value && !/^9 \d{4} \d{4}$/.test(input.value)
            ? 'Ingresa el teléfono con el formato 9 1234 5678.' : '',
    );
    const format = () => {
        if (/^9\d{8}$/.test(input.value)) {
            input.value = `${input.value.slice(0, 1)} ${input.value.slice(1, 5)} ${input.value.slice(5)}`;
        }
        validate();
    };
    input.addEventListener('input', format);
    input.addEventListener('blur', format);
});

document.querySelectorAll('[data-stock-minimo]').forEach((input) => {
    const error = document.getElementById('stock-minimo-error');
    const validate = () => {
        let message = '';
        if (input.value && !/^(0|[1-9][0-9]*)$/.test(input.value)) {
            message = 'Ingresa un número entero sin ceros al inicio, por ejemplo 1 en lugar de 01.';
        } else if (input.value && Number(input.value) > 4294967295) {
            message = 'El stock mínimo no puede superar 4294967295.';
        }
        input.setCustomValidity(message);
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
        error.textContent = message;
        error.hidden = !message;
    };
    input.addEventListener('input', validate);
    validate();
});

document.querySelectorAll('[data-barcode-input]').forEach((input) => {
    input.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' || event.isComposing) return;
        event.preventDefault();
        input.form.querySelector('[name="categoria_id"]')?.focus();
    });
});
