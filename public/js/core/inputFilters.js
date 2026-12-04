/* =========================================================
   LukApp · inputFilters.js
   Restringe lo que se puede escribir en ciertos campos:
     [data-only-letters] -> letras (con tildes/ñ), espacios, guion y apóstrofo
     [data-only-phone]   -> solo números, espacios, +, -, ( )
   El servidor vuelve a validar todo.
   ========================================================= */

const RULES = {
    onlyLetters: { allowed: /[\p{L} '\-]/u, strip: /[^\p{L} '\-]/gu },
    onlyPhone: { allowed: /[0-9+\-() ]/, strip: /[^0-9+\-() ]/g },
};

export function isValidName(value) {
    const v = String(value).trim();
    return /^[\p{L}\s'-]+$/u.test(v) && /\p{L}/u.test(v);
}

export function isValidPhone(value) {
    return /^\+?[0-9\s()-]{7,20}$/.test(String(value).trim());
}

export function initInputFilters(root = document) {
    root.querySelectorAll('[data-only-letters]').forEach(input => attach(input, RULES.onlyLetters));
}

function attach(input, rule) {
    if (input.dataset.filterReady) return;
    input.dataset.filterReady = '1';

    // Bloquea la tecla si no es un carácter permitido (no afecta Backspace, flechas, Ctrl+V, etc.)
    input.addEventListener('keydown', event => {
        if (event.ctrlKey || event.metaKey || event.altKey || event.key.length !== 1) return;
        if (!rule.allowed.test(event.key)) event.preventDefault();
    });

    // Limpia lo que llegue por pegar o autocompletar
    input.addEventListener('input', () => {
        const clean = input.value.replace(rule.strip, '');
        if (clean !== input.value) {
            const pos = Math.max(0, (input.selectionStart ?? clean.length) - (input.value.length - clean.length));
            input.value = clean;
            input.setSelectionRange?.(pos, pos);
        }
    });
}
