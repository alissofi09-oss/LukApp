/* =========================================================
   LukApp · authController.js
   Controlador para el inicio de sesión.
   ========================================================= */
import { login, restoreAccount, confirmRestore } from './authModel.js';
import { route } from '../core/session.js';
import { getLoginFormData, setLoading, showMessage, showRestoreOption, showRestoreCodeForm, clearMessage, togglePasswordVisibility } from './authView.js';

function initializeAuth() {
    const form = document.getElementById('loginForm');
    if (!form) return;

    // Si ya hay sesión, Laravel redirige desde el servidor (middleware "guest").

    form.addEventListener('submit', handleLogin);
    document.getElementById('btnTogglePassword')?.addEventListener('click', togglePasswordVisibility);

    // Recuperar contraseña con código por correo
    document.getElementById('btnForgotPassword')?.addEventListener('click', () => {
        const email = document.getElementById('userEmail')?.value.trim();
        window.location.href = route('forgot') + (email ? `?email=${encodeURIComponent(email)}` : '');
    });

    // Vino de "Continuar con Google" con una cuenta eliminada: pedir el código que se envió al correo
    const restoreEmail = form.dataset.restoreEmail;
    if (restoreEmail) {
        askRestoreCode(document.getElementById('loginMessage')?.textContent.trim() || 'Escribe el código que te enviamos.', restoreEmail);
    }

    // Redirección directa al registro
    document.getElementById('btnRegister')?.addEventListener('click', () => {
        window.location.href = route('register');
    });


}

async function handleLogin(event) {
    event.preventDefault();
    clearMessage();

    const { email, password, remember } = getLoginFormData();

    if (!email) return showMessage('Ingresa tu correo electrónico.');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return showMessage('Ingresa un correo electrónico válido.');
    if (!password) return showMessage('Ingresa tu contraseña.');

    setLoading(true);

    const result = await login(email, password, remember);

    if (!result.success) {
        setLoading(false);
        if (result.restorable) {
            showRestoreOption(result.message, () => handleRestore(email, password, remember));
        } else {
            showMessage(result.message);
        }
        return;
    }

    finishLogin(result);
}

async function handleRestore(email, password, remember) {
    clearMessage();
    setLoading(true);
    const result = await restoreAccount(email, password, remember);
    setLoading(false);
    if (!result.success) {
        showMessage(result.message);
        return;
    }
    askRestoreCode(result.message, result.email, remember);
}

/** Paso 2: el código que llegó al correo. Sin él, la contraseña sola no basta para recuperar la cuenta. */
function askRestoreCode(message, email, remember = false) {
    showRestoreCodeForm(message, async code => {
        const result = await confirmRestore(email, code, remember);
        if (!result.success) {
            askRestoreCode(result.message, email, remember); // código incorrecto o vencido: se puede reintentar
            return;
        }
        finishLogin(result);
    });
}

function finishLogin(result) {
    showMessage(result.message || 'Sesión iniciada. Redirigiendo...', 'success');

    // Redirección según el rol (la decide el servidor)
    setTimeout(() => {
        window.location.replace(result.redirect || route('dashboard'));
    }, 300);
}

document.addEventListener('DOMContentLoaded', initializeAuth);
