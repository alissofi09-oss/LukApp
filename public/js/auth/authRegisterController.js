/* =========================================================
   LukApp · authRegisterController.js
   Orquesta la validación de registro y conexión con el modelo.
   ========================================================= */

import { register } from './authModel.js';
import { route } from '../core/session.js';
import { getRegisterFormData, showMessage, setLoading } from './authRegisterView.js';
import { initInputFilters, isValidName } from '../core/inputFilters.js';
import { initPhoneInputs, isPhoneComplete, phoneHint } from '../core/phoneInput.js';
import { initStrengthMeters } from '../core/passwordStrength.js';

document.addEventListener('DOMContentLoaded', () => {
    initInputFilters();
    initPhoneInputs();
    initStrengthMeters();
    document.getElementById('registerForm')?.addEventListener('submit', handleRegister);
});

async function handleRegister(event) {
    event.preventDefault();

    const { name, email, phone, occupation, password, confirmPassword } = getRegisterFormData();

    // Validaciones en cliente (el servidor vuelve a validar todo)
    if (!name || !email || !phone || !password) return showMessage('Completa los campos obligatorios (Nombre, Correo, Teléfono y Contraseña).');
    if (!isValidName(name)) return showMessage('El nombre solo puede contener letras, espacios, guion o apóstrofo.');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return showMessage('Ingresa un correo electrónico válido.');
    const phoneInput = document.getElementById('userPhone');
    if (!isPhoneComplete(phoneInput)) return showMessage(phoneHint(phoneInput));
    if (password.length < 8 || !/\p{L}/u.test(password) || !/\d/.test(password)) return showMessage('La contraseña debe tener mínimo 8 caracteres, con letras y números.');
    if (password !== confirmPassword) return showMessage('Las contraseñas no coinciden.');

    setLoading(true);

    const result = await register({ name, email, phone, occupation, password, confirmPassword });

    if (!result.success) {
        setLoading(false);
        return showMessage(result.message);
    }

    showMessage(result.message || 'Registro exitoso. Preparando tu panel...', 'success');

    setTimeout(() => window.location.replace(result.redirect || route('dashboard')), 500);
}
