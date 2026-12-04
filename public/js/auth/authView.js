/* =========================================================
   LukApp · authView.js
   ========================================================= */

export function getLoginFormData() {
    return {
        email: document.getElementById('userEmail')?.value.trim() || '',
        password: document.getElementById('userPassword')?.value || '',
        remember: document.getElementById('rememberSession')?.checked ?? true
    };
}

export function setLoading(isLoading) {
    const button = document.getElementById('btnLogin');
    if (!button) return;
    button.disabled = isLoading;
    button.textContent = isLoading ? 'Ingresando...' : 'Ingresar a LukApp';
}

export function showMessage(message, type = 'error') {
    const box = document.getElementById('loginMessage');
    if (!box) return;
    box.hidden = false;
    box.className = `form-message ${type}`;
    box.textContent = message;
}

/** Mensaje de cuenta eliminada con el botón para recuperarla. */
export function showRestoreOption(message, onRestore) {
    const box = document.getElementById('loginMessage');
    if (!box) return;
    box.hidden = false;
    box.className = 'form-message info restore-message';
    box.textContent = '';

    const text = document.createElement('p');
    text.textContent = message;

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn-restore-account';
    button.textContent = 'Recuperar mi cuenta';
    button.addEventListener('click', () => {
        button.disabled = true;
        onRestore();
    });

    box.append(text, button);
}

export function clearMessage() {
    const box = document.getElementById('loginMessage');
    if (!box) return;
    box.hidden = true;
    box.textContent = '';
    box.className = 'form-message';
}

export function togglePasswordVisibility() {
    const input = document.getElementById('userPassword');
    const button = document.getElementById('btnTogglePassword');
    if (!input || !button) return;

    const showing = input.type === 'text';
    input.type = showing ? 'password' : 'text';
    button.textContent = showing ? 'Mostrar' : 'Ocultar';
    button.setAttribute('aria-pressed', String(!showing));
}

/* ---------- Seguridad ---------- */
export const STRONG_PASSWORD_MESSAGE = 'La contraseña debe tener mínimo 8 caracteres, con letras y números.';

export function isStrongPassword(value) {
    return String(value).length >= 8 && /\p{L}/u.test(value) && /\d/.test(value);
}

/** Formulario para escribir el código que llegó al correo (recuperar cuenta eliminada). */
export function showRestoreCodeForm(message, onSubmit) {
    const box = document.getElementById('loginMessage');
    if (!box) return;
    box.hidden = false;
    box.className = 'form-message info restore-message';
    box.textContent = '';

    const text = document.createElement('p');
    text.textContent = message;

    const form = document.createElement('form');
    form.className = 'restore-code-form';
    form.noValidate = true;
    form.innerHTML = `
        <label for="restoreCode">Código de 6 dígitos</label>
        <input type="text" id="restoreCode" class="code-input" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000" required>
        <button type="submit" class="btn-restore-account">Confirmar y recuperar</button>`;
    const input = form.querySelector('input');
    input.addEventListener('input', () => { input.value = input.value.replace(/\D/g, '').slice(0, 6); });
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (input.value.length !== 6) { input.focus(); return; }
        form.querySelector('button').disabled = true;
        onSubmit(input.value, () => { form.querySelector('button').disabled = false; });
    });

    box.append(text, form);
    input.focus();
}
