/* =========================================================
   LukApp · phoneInput.js
   Teléfono con selector de país (indicativo) y el número
   separado según el país mientras se escribe:
     Colombia  +57 300 123 4567     México  +52 55 1234 5678
   Uso: <input type="tel" data-only-phone>  (se arma solo)
   El valor que se envía es "+57 300 123 4567".
   ========================================================= */

import { flagSvg } from './flags.js';

// groups = tamaño de cada bloque de dígitos; el total es la cantidad exacta de dígitos del número
export const COUNTRIES = [
    { iso: 'CO', name: 'Colombia', dial: '57', groups: [3, 3, 4] },
    { iso: 'MX', name: 'México', dial: '52', groups: [2, 4, 4] },
    { iso: 'AR', name: 'Argentina', dial: '54', groups: [2, 4, 4] },
    { iso: 'BO', name: 'Bolivia', dial: '591', groups: [1, 3, 4] },
    { iso: 'BR', name: 'Brasil', dial: '55', groups: [2, 5, 4] },
    { iso: 'CL', name: 'Chile', dial: '56', groups: [1, 4, 4] },
    { iso: 'CR', name: 'Costa Rica', dial: '506', groups: [4, 4] },
    { iso: 'EC', name: 'Ecuador', dial: '593', groups: [2, 3, 4] },
    { iso: 'SV', name: 'El Salvador', dial: '503', groups: [4, 4] },
    { iso: 'ES', name: 'España', dial: '34', groups: [3, 2, 2, 2] },
    { iso: 'US', name: 'Estados Unidos / Canadá', dial: '1', groups: [3, 3, 4] },
    { iso: 'GT', name: 'Guatemala', dial: '502', groups: [4, 4] },
    { iso: 'HN', name: 'Honduras', dial: '504', groups: [4, 4] },
    { iso: 'NI', name: 'Nicaragua', dial: '505', groups: [4, 4] },
    { iso: 'PA', name: 'Panamá', dial: '507', groups: [4, 4] },
    { iso: 'PY', name: 'Paraguay', dial: '595', groups: [3, 3, 3] },
    { iso: 'PE', name: 'Perú', dial: '51', groups: [3, 3, 3] },
    { iso: 'DO', name: 'República Dominicana', dial: '1', groups: [3, 3, 4], prefixes: ['809', '829', '849'] },
    { iso: 'UY', name: 'Uruguay', dial: '598', groups: [2, 3, 3] },
    { iso: 'VE', name: 'Venezuela', dial: '58', groups: [3, 3, 4] },
];

const byIso = iso => COUNTRIES.find(c => c.iso === iso) || COUNTRIES[0];
const totalDigits = country => country.groups.reduce((a, b) => a + b, 0);

/** "3001234567" -> "300 123 4567" según los bloques del país. */
export function formatNational(digits, country) {
    const out = [];
    let i = 0;
    for (const size of country.groups) {
        if (i >= digits.length) break;
        out.push(digits.slice(i, i + size));
        i += size;
    }
    return out.join(' ');
}

/** "+57 300 123 4567" -> { country, digits } (el indicativo más largo que coincida). */
export function parsePhone(value) {
    const raw = String(value || '').trim();
    const all = raw.replace(/\D/g, '');
    if (!raw.startsWith('+')) return { country: COUNTRIES[0], digits: all };
    const candidates = COUNTRIES.filter(c => all.startsWith(c.dial)).sort((a, b) => b.dial.length - a.dial.length);
    let country = candidates[0] || COUNTRIES[0];
    const rest = country && candidates.length ? all.slice(country.dial.length) : all;
    // +1: República Dominicana si el código de área es suyo
    if (country?.dial === '1') {
        country = COUNTRIES.find(c => c.prefixes?.includes(rest.slice(0, 3))) || byIso('US');
    }
    return { country, digits: rest };
}

function wrapperOf(input) {
    return input.closest('.phone-field');
}

function selectedCountry(input) {
    return byIso(wrapperOf(input)?.querySelector('select')?.value);
}

/** Valor completo para guardar: "+57 300 123 4567" ('' si está vacío). */
export function getPhoneValue(input) {
    const digits = input.value.replace(/\D/g, '');
    if (!digits) return '';
    const country = selectedCountry(input);
    return `+${country.dial} ${formatNational(digits, country)}`;
}

/** ¿Tiene la cantidad exacta de dígitos del país elegido? */
export function isPhoneComplete(input) {
    const digits = input.value.replace(/\D/g, '');
    return digits.length === totalDigits(selectedCountry(input));
}

export function phoneHint(input) {
    const country = selectedCountry(input);
    return `El número de ${country.name} tiene ${totalDigits(country)} dígitos.`;
}

/** Pone un teléfono guardado ("+57 300 123 4567") en el campo y en el selector. */
export function setPhoneValue(input, value) {
    attachPhoneInput(input);
    const { country, digits } = parsePhone(value);
    wrapperOf(input).querySelector('select').value = country.iso;
    input.value = formatNational(digits.slice(0, totalDigits(country)), country);
    updatePlaceholder(input);
}

/** Lo que se ve con el selector cerrado: bandera + indicativo (la lista sigue mostrando los nombres). */
function updateFace(input) {
    const wrapper = wrapperOf(input);
    const face = wrapper?.querySelector('.phone-country-face');
    if (!face) return;
    const country = selectedCountry(input);
    face.innerHTML = `${flagSvg(country.iso)}<span>+${country.dial}</span>`;
    wrapper.querySelector('select').title = `${country.name} (+${country.dial})`;
}

function updatePlaceholder(input) {
    updateFace(input);
    const country = selectedCountry(input);
    const sample = '3001234567890'.slice(0, totalDigits(country));
    input.placeholder = formatNational(sample, country);
    input.maxLength = totalDigits(country) + country.groups.length - 1;
}

export function attachPhoneInput(input) {
    if (input.dataset.phoneReady) return;
    input.dataset.phoneReady = '1';
    input.setAttribute('inputmode', 'numeric');
    input.removeAttribute('maxlength');

    const wrapper = document.createElement('div');
    wrapper.className = 'phone-field';
    const select = document.createElement('select');
    select.className = 'phone-country';
    select.setAttribute('aria-label', 'Indicativo del país');
    select.innerHTML = COUNTRIES.map(c => `<option value="${c.iso}">+${c.dial} · ${c.name}</option>`).join('');
    const selectWrap = document.createElement('div');
    selectWrap.className = 'phone-country-wrap';
    const face = document.createElement('span');
    face.className = 'phone-country-face';
    face.setAttribute('aria-hidden', 'true');
    selectWrap.append(select, face);
    input.parentNode.insertBefore(wrapper, input);
    wrapper.append(selectWrap, input);

    const { country, digits } = parsePhone(input.value);
    select.value = country.iso;
    input.value = formatNational(digits, country);
    updatePlaceholder(input);

    const reformat = () => {
        const c = selectedCountry(input);
        const caretDigits = input.value.slice(0, input.selectionStart ?? input.value.length).replace(/\D/g, '').length;
        const d = input.value.replace(/\D/g, '').slice(0, totalDigits(c));
        input.value = formatNational(d, c);
        let pos = 0, seen = 0;
        while (pos < input.value.length && seen < caretDigits) { if (/\d/.test(input.value[pos])) seen++; pos++; }
        input.setSelectionRange?.(pos, pos);
    };
    input.addEventListener('keydown', e => {
        if (e.ctrlKey || e.metaKey || e.altKey || e.key.length !== 1) return;
        if (!/\d/.test(e.key)) e.preventDefault();
    });
    input.addEventListener('input', reformat);
    // Si pegan un número con indicativo (+52 ...), se elige el país automáticamente
    input.addEventListener('paste', e => {
        const text = e.clipboardData?.getData('text') || '';
        if (!text.trim().startsWith('+')) return;
        e.preventDefault();
        setPhoneValue(input, text);
    });
    select.addEventListener('change', () => { updatePlaceholder(input); reformat(); input.focus(); });
}

export function initPhoneInputs(root = document) {
    root.querySelectorAll('input[data-only-phone]').forEach(attachPhoneInput);
}
