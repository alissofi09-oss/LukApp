/* =========================================================
   LukApp · moneyInput.js
   Campos de dinero con separadores mientras se escribe,
   según la moneda del usuario:
     COP  1'500.000      (' millones · . miles · , decimales)
     USD  1,500,000.50   (, miles · . decimales)
     EUR  1.500.000,50   (. miles · , decimales)
   Uso: <input type="text" inputmode="decimal" data-money>
   Antes de enviar, parseMoney() devuelve el número limpio.
   ========================================================= */
import { currencyConfig, groupDigits } from './prefs.js';

const MAX_INT_DIGITS = 13; // el servidor acepta hasta 9.999.999.999.999

/** "1'500.000,5" -> 1500000.5 (según la moneda del usuario). */
export function parseMoney(text) {
    const cfg = currencyConfig();
    const raw = String(text ?? '').trim();
    if (!raw) return 0;
    // En COP y EUR la coma es decimal; en USD el punto. Todo lo demás son separadores.
    const lastDecimal = raw.lastIndexOf(cfg.decimal);
    let intPart = raw, fracPart = '';
    if (lastDecimal !== -1) {
        intPart = raw.slice(0, lastDecimal);
        fracPart = raw.slice(lastDecimal + 1);
    }
    const int = intPart.replace(/\D/g, '') || '0';
    const frac = fracPart.replace(/\D/g, '').slice(0, 2);
    return Number(frac ? `${int}.${frac}` : int);
}

/** 1500000.5 -> "1'500.000,5" (formato de campo). */
export function formatMoneyInput(value) {
    const cfg = currencyConfig();
    const n = Number(value);
    if (!Number.isFinite(n) || n === 0) return '';
    const [int, frac] = String(Math.abs(Math.round(n * 100) / 100)).split('.');
    return groupDigits(int, cfg, true) + (frac ? cfg.decimal + frac : '');
}

function reformat(input) {
    const cfg = currencyConfig();
    const value = input.value;
    const caret = input.selectionStart ?? value.length;
    // Cuántos dígitos (y separador decimal) hay antes del cursor, para reubicarlo después de formatear
    const isToken = ch => /\d/.test(ch) || ch === cfg.decimal;
    const digitsBefore = [...value.slice(0, caret)].filter(isToken).length;

    const decimalIndex = value.indexOf(cfg.decimal);
    // Al escribir el separador decimal en COP también se acepta (centavos opcionales)
    let intDigits = (decimalIndex === -1 ? value : value.slice(0, decimalIndex)).replace(/\D/g, '').slice(0, MAX_INT_DIGITS);
    let fracDigits = decimalIndex === -1 ? null : value.slice(decimalIndex + 1).replace(/\D/g, '').slice(0, 2);

    if (!intDigits && fracDigits === null) { input.value = ''; return; }
    let out = groupDigits(intDigits || '0', cfg, true);
    if (fracDigits !== null) out += cfg.decimal + fracDigits;
    input.value = out;

    // Recolocar el cursor después del mismo número de dígitos (o al final si se escribía al final)
    let pos = out.length;
    if (caret < value.length) {
        let seen = 0;
        pos = 0;
        while (pos < out.length && seen < digitsBefore) {
            if (isToken(out[pos])) seen++;
            pos++;
        }
    }
    input.setSelectionRange?.(pos, pos);
}

export function attachMoneyInput(input) {
    if (input.dataset.moneyReady) return;
    input.dataset.moneyReady = '1';
    input.setAttribute('inputmode', 'decimal');
    input.setAttribute('autocomplete', 'off');
    if (input.value) input.value = formatMoneyInput(parseFloat(input.value));

    input.addEventListener('keydown', event => {
        if (event.ctrlKey || event.metaKey || event.altKey || event.key.length !== 1) return;
        const cfg = currencyConfig();
        const allowed = /\d/.test(event.key) || event.key === cfg.decimal || event.key === cfg.group || event.key === "'";
        if (!allowed) event.preventDefault();
    });
    input.addEventListener('input', () => reformat(input));
}

export function initMoneyInputs(root = document) {
    root.querySelectorAll('[data-money]').forEach(attachMoneyInput);
}

/** Reemplaza en un objeto de FormData los campos de dinero por su número limpio. */
export function normalizeMoneyFields(form, data) {
    form.querySelectorAll('[data-money]').forEach(input => {
        if (input.name) data[input.name] = parseMoney(input.value);
    });
    return data;
}
