/* =========================================================
   LukApp · passwordRecovery.js
   "¿Olvidaste tu contraseña?": 1) correo -> código por email,
   2) código + contraseña nueva.
   ========================================================= */
import { requestPasswordCode, resetPassword } from './authModel.js';
import { route } from '../core/session.js';
import { isStrongPassword, STRONG_PASSWORD_MESSAGE } from './authView.js';
import { initStrengthMeters } from '../core/passwordStrength.js';

const $ = id => document.getElementById(id);
let currentEmail = '';

function show(message, type = 'error') {
    const box = $('recoveryMessage');
    box.hidden = false;
    box.className = `form-message ${type}`;
    box.textContent = message;
}

function busy(button, isBusy, label) {
    button.disabled = isBusy;
    if (isBusy) { button.dataset.label = button.textContent; button.textContent = label; }
    else if (button.dataset.label) button.textContent = button.dataset.label;
}

async function sendCode(event) {
    event?.preventDefault();
    const email = (currentEmail || $('recoveryEmail').value).trim().toLowerCase();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return show('Ingresa un correo electrónico válido.');

    const button = event?.type === 'submit' ? $('btnSendCode') : $('btnResendCode');
    busy(button, true, 'Enviando...');
    const result = await requestPasswordCode(email);
    busy(button, false);

    if (!result.success) return show(result.message);

    currentEmail = email;
    show(result.message, 'success');
    $('recoveryEmailForm').hidden = true;
    $('recoveryResetForm').hidden = false;
    $('recoveryTitle').textContent = 'Escribe el código';
    $('recoveryCode').focus();
}

async function submitReset(event) {
    event.preventDefault();
    const code = $('recoveryCode').value.replace(/\D/g, '');
    const password = $('recoveryPassword').value;
    const confirmPassword = $('recoveryPasswordConfirm').value;

    if (code.length !== 6) return show('El código tiene 6 dígitos.');
    if (!isStrongPassword(password)) return show(STRONG_PASSWORD_MESSAGE);
    if (password !== confirmPassword) return show('Las contraseñas no coinciden.');

    busy($('btnResetPassword'), true, 'Cambiando...');
    const result = await resetPassword({ email: currentEmail, code, password, confirmPassword });
    busy($('btnResetPassword'), false);

    if (!result.success) return show(result.message);

    show(result.message, 'success');
    setTimeout(() => window.location.replace(route('login')), 1800);
}

document.addEventListener('DOMContentLoaded', () => {
    initStrengthMeters();
    $('recoveryEmailForm')?.addEventListener('submit', sendCode);
    $('recoveryResetForm')?.addEventListener('submit', submitReset);
    $('btnResendCode')?.addEventListener('click', sendCode);
    $('recoveryCode')?.addEventListener('input', e => { e.target.value = e.target.value.replace(/\D/g, '').slice(0, 6); });
});
