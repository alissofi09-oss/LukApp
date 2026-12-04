/* =========================================================
   LukApp · prefs.js
   Preferencias del usuario (moneda e idioma) y formatos:
   dinero, números compactos y fechas.
   Los valores vienen del servidor en window.LUKAPP.prefs.
   ========================================================= */

const BOOT = window.LUKAPP || {};

const CURRENCIES = {
    // group: separador de miles · decimal: separador decimal · decimals: decimales a mostrar
    COP: { symbol: '$', group: '.', decimal: ',', decimals: 0, millions: "'" },
    USD: { symbol: 'US$', group: ',', decimal: '.', decimals: 2, millions: ',' },
    EUR: { symbol: '€', group: '.', decimal: ',', decimals: 2, millions: '.' },
};

export function prefs() {
    const p = BOOT.prefs || {};
    return {
        currency: CURRENCIES[p.currency] ? p.currency : 'COP',
        language: p.language === 'en' ? 'en' : 'es',
    };
}

export function currencyConfig() {
    return CURRENCIES[prefs().currency];
}

/** Locale para fechas y textos: es-CO o en-US. */
export function locale() {
    return prefs().language === 'en' ? 'en-US' : 'es-CO';
}

/** Agrupa los dígitos de la parte entera. withMillions: usa ' para los millones (formato de los campos en COP). */
export function groupDigits(intDigits, cfg = currencyConfig(), withMillions = false) {
    const digits = String(intDigits).replace(/^0+(?=\d)/, '');
    const groups = [];
    for (let i = digits.length; i > 0; i -= 3) groups.unshift(digits.slice(Math.max(0, i - 3), i));
    let out = groups[0] || '0';
    for (let g = 1; g < groups.length; g++) {
        const fromRight = groups.length - g; // 1 = miles, 2 = millones, 3 = miles de millones...
        out += (withMillions && fromRight === 2 ? cfg.millions : cfg.group) + groups[g];
    }
    return out;
}

/** Número con el formato de la moneda, sin símbolo. */
export function formatNumber(value, { decimals } = {}) {
    const cfg = currencyConfig();
    const n = Number(value || 0);
    // Los decimales solo se muestran si el valor los tiene (15,308,760 en vez de 15,308,760.00)
    const d = decimals ?? (Number.isInteger(n) ? 0 : cfg.decimals);
    const fixed = Math.abs(n).toFixed(d);
    const [int, frac] = fixed.split('.');
    return (n < 0 ? '-' : '') + groupDigits(int, cfg) + (frac ? cfg.decimal + frac : '');
}

/** Dinero con símbolo: "$ 1.500.000", "US$ 1,500.00", "€ 1.500,00". */
export function formatMoney(value, { sign = false } = {}) {
    const n = Number(value || 0);
    const prefix = sign && n > 0 ? '+' : n < 0 ? '-' : '';
    return `${prefix}${currencyConfig().symbol} ${formatNumber(Math.abs(n))}`;
}

/** Valor compacto para ejes de gráficos: "$1,5 M", "US$2.3K". */
export function formatCompact(value) {
    const n = Number(value || 0);
    if (n === 0) return `${currencyConfig().symbol}0`;
    return currencyConfig().symbol + new Intl.NumberFormat(locale(), { notation: 'compact', maximumFractionDigits: 1 }).format(n);
}

/** Fecha corta según el idioma: "17 nov 2026" / "Nov 17, 2026". */
export function formatDate(value, options = { day: '2-digit', month: 'short', year: 'numeric' }) {
    if (!value) return '';
    const date = /^\d{4}-\d{2}-\d{2}$/.test(String(value)) ? new Date(value + 'T00:00:00') : new Date(value);
    return date.toLocaleDateString(locale(), options);
}

export function formatDateTime(value, options = { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }) {
    return value ? new Date(value).toLocaleString(locale(), options) : '';
}
