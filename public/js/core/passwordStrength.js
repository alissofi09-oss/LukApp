/* =========================================================
   LukApp · passwordStrength.js
   Medidor de seguridad de la contraseña: Débil · Media · Segura.
   Uso: <input type="password" data-strength-meter>
   ========================================================= */

const COMMON = ['123456', '1234567', '12345678', '123456789', 'password', 'contraseña', 'contrasena', 'qwerty', 'lukapp', 'abc123', '111111', 'colombia', 'admin'];

/** Devuelve { level: 0..3, label, tips[] }. 0 = vacía, 1 = débil, 2 = media, 3 = segura. */
export function passwordStrength(value) {
    const pw = String(value || '');
    if (!pw) return { level: 0, label: '', tips: [] };

    const lower = /\p{Ll}/u.test(pw), upper = /\p{Lu}/u.test(pw), digit = /\d/.test(pw), symbol = /[^\p{L}\d]/u.test(pw);
    const kinds = [lower, upper, digit, symbol].filter(Boolean).length;
    const common = COMMON.some(c => pw.toLowerCase().includes(c));
    const repeated = /(.)\1{2,}/.test(pw);
    const meetsMinimum = pw.length >= 8 && (lower || upper) && digit; // lo que exige el servidor

    const tips = [];
    if (pw.length < 8) tips.push('Usa al menos 8 caracteres');
    if (!(lower || upper)) tips.push('agrega letras');
    if (!digit) tips.push('agrega números');
    if (meetsMinimum && !upper) tips.push('agrega mayúsculas');
    if (meetsMinimum && !symbol) tips.push('agrega un símbolo (! # $ ...)');
    if (common) tips.push('evita palabras o números muy usados');
    if (repeated) tips.push('evita repetir el mismo carácter');

    let level = 1;
    if (meetsMinimum && !common) level = 2;
    if (level === 2 && !repeated && ((pw.length >= 10 && kinds >= 4) || (pw.length >= 12 && kinds >= 3))) level = 3;

    return { level, label: ['', 'Débil', 'Media', 'Segura'][level], tips };
}

export function attachStrengthMeter(input) {
    if (input.dataset.meterReady) return;
    input.dataset.meterReady = '1';

    const meter = document.createElement('div');
    meter.className = 'password-meter';
    meter.setAttribute('aria-live', 'polite');
    meter.innerHTML = `
        <div class="password-meter__bar" aria-hidden="true"><span></span><span></span><span></span></div>
        <p class="password-meter__text"><strong class="password-meter__label"></strong> <span class="password-meter__tips"></span></p>`;
    meter.hidden = true;
    (input.closest('.password-field') || input).insertAdjacentElement('afterend', meter);

    const update = () => {
        const { level, label, tips } = passwordStrength(input.value);
        meter.hidden = level === 0;
        meter.dataset.level = String(level);
        meter.querySelector('.password-meter__label').textContent = label ? `Seguridad: ${label}` : '';
        const text = tips.join(', ');
        // "¡Muy bien!" solo cuando de verdad es segura; vacía no muestra nada
        meter.querySelector('.password-meter__tips').textContent = level === 0 ? ''
            : tips.length ? `· ${text.charAt(0).toUpperCase()}${text.slice(1)}.`
            : level === 3 ? '· ¡Muy bien!' : '';
    };
    input.addEventListener('input', update);
    update();
}

export function initStrengthMeters(root = document) {
    root.querySelectorAll('input[data-strength-meter]').forEach(attachStrengthMeter);
}
