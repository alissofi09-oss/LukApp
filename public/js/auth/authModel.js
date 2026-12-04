/* =========================================================
   LukApp · authModel.js
   Autenticación contra la API de Laravel (Sanctum + sesión).
   Las contraseñas se validan y se guardan con hash (bcrypt) en
   el servidor; ya no se calcula ningún hash en el navegador.
   ========================================================= */
import { api, errorMessage } from '../services/apiClient.js';
import { getCurrentUser as sessionUser, isAuthenticated as sessionActive } from '../core/session.js';

export async function login(email, password, remember = true) {
    try {
        const res = await api.post('/auth/login', { email, password, remember });
        return { success: true, user: res.data, redirect: res.redirect, message: res.message };
    } catch (error) {
        // 409 = la cuenta está en la papelera y el propio usuario puede recuperarla
        return { success: false, message: errorMessage(error), restorable: Boolean(error?.data?.restorable) };
    }
}

/** Recuperar una cuenta eliminada, paso 1: correo + contraseña -> llega un código al correo. */
export async function restoreAccount(email, password, remember = false) {
    try {
        const res = await api.post('/auth/restore-account', { email, password, remember });
        return { success: true, codeRequired: Boolean(res.code_required), email: res.email || email, message: res.message };
    } catch (error) {
        return { success: false, message: errorMessage(error) };
    }
}

/** Recuperar una cuenta eliminada, paso 2: código del correo -> se restaura e inicia sesión. */
export async function confirmRestore(email, code, remember = false) {
    try {
        const res = await api.post('/auth/restore-account/confirm', { email, code, remember });
        return { success: true, user: res.data, redirect: res.redirect, message: res.message };
    } catch (error) {
        return { success: false, message: errorMessage(error) };
    }
}

/** "¿Olvidaste tu contraseña?" paso 1: envía el código al correo. */
export async function requestPasswordCode(email) {
    try {
        const res = await api.post('/auth/forgot-password', { email });
        return { success: true, message: res.message };
    } catch (error) {
        return { success: false, message: errorMessage(error) };
    }
}

/** "¿Olvidaste tu contraseña?" paso 2: código + contraseña nueva. */
export async function resetPassword({ email, code, password, confirmPassword }) {
    try {
        const res = await api.post('/auth/reset-password', { email, code, password, password_confirmation: confirmPassword });
        return { success: true, message: res.message };
    } catch (error) {
        return { success: false, message: errorMessage(error) };
    }
}

export async function register({ name, email, phone, occupation, password, confirmPassword }) {
    try {
        const res = await api.post('/auth/register', {
            name, email, phone, occupation, password, password_confirmation: confirmPassword
        });
        return { success: true, user: res.data, redirect: res.redirect, message: res.message };
    } catch (error) {
        return { success: false, message: errorMessage(error) };
    }
}

export function getCurrentUser() {
    return sessionUser();
}

export function isAuthenticated() {
    return sessionActive();
}

export async function logout() {
    await api.post('/auth/logout');
}
