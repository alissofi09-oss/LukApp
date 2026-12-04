/* =========================================================
   LukApp · flags.js
   Banderas simplificadas en SVG (30 × 20) para el selector de país
   del teléfono. Se dibujan en el código porque Windows no muestra
   las banderas emoji (muestra letras como "CO").
   ========================================================= */

const W = 30, H = 20;

const hStripes = (colors, weights = colors.map(() => 1)) => {
    const total = weights.reduce((a, b) => a + b, 0);
    let y = 0;
    return colors.map((c, i) => {
        const h = (weights[i] / total) * H;
        const r = `<rect x="0" y="${y.toFixed(2)}" width="${W}" height="${(h + 0.05).toFixed(2)}" fill="${c}"/>`;
        y += h;
        return r;
    }).join('');
};

const vStripes = colors => colors.map((c, i) => `<rect x="${(i * W) / colors.length}" y="0" width="${W / colors.length + 0.05}" height="${H}" fill="${c}"/>`).join('');

const star = (cx, cy, r, fill) => {
    const pts = [];
    for (let i = 0; i < 10; i++) {
        const a = -Math.PI / 2 + (i * Math.PI) / 5;
        const rad = i % 2 === 0 ? r : r * 0.45;
        pts.push(`${(cx + rad * Math.cos(a)).toFixed(2)},${(cy + rad * Math.sin(a)).toFixed(2)}`);
    }
    return `<polygon points="${pts.join(' ')}" fill="${fill}"/>`;
};

const FLAGS = {
    CO: hStripes(['#FCD116', '#003893', '#CE1126'], [2, 1, 1]),
    EC: hStripes(['#FFDD00', '#034EA2', '#ED1C24'], [2, 1, 1]) + `<circle cx="15" cy="10" r="2.6" fill="#7A5C2E" opacity=".85"/>`,
    VE: hStripes(['#FFCC00', '#00247D', '#CF142B'])
        + [0, 1, 2, 3, 4, 5, 6, 7].map(i => { const a = Math.PI * (0.15 + (i * 0.7) / 7); return star(15 - 5.2 * Math.cos(a), 11.6 - 4.2 * Math.sin(a), 0.9, '#fff'); }).join(''),
    MX: vStripes(['#006847', '#FFFFFF', '#CE1126']) + `<circle cx="15" cy="10" r="2.4" fill="#8C5A2B" opacity=".8"/>`,
    AR: hStripes(['#74ACDF', '#FFFFFF', '#74ACDF']) + `<circle cx="15" cy="10" r="2.1" fill="#F6B40E"/>`,
    BO: hStripes(['#D52B1E', '#F9E300', '#007934']),
    BR: `<rect width="${W}" height="${H}" fill="#009C3B"/><polygon points="15,2.5 27,10 15,17.5 3,10" fill="#FFDF00"/><circle cx="15" cy="10" r="4.2" fill="#002776"/>`,
    CL: `<rect width="${W}" height="${H}" fill="#D52B1E"/><rect width="${W}" height="10" fill="#FFFFFF"/><rect width="10" height="10" fill="#0039A6"/>` + star(5, 5, 2.6, '#fff'),
    CR: hStripes(['#002B7F', '#FFFFFF', '#CE1126', '#FFFFFF', '#002B7F'], [1, 1, 2, 1, 1]),
    SV: hStripes(['#0F47AF', '#FFFFFF', '#0F47AF']) + `<circle cx="15" cy="10" r="1.8" fill="#E0B84C"/>`,
    ES: hStripes(['#AA151B', '#F1BF00', '#AA151B'], [1, 2, 1]),
    US: hStripes(Array.from({ length: 13 }, (_, i) => (i % 2 ? '#FFFFFF' : '#B22234'))) + `<rect width="12" height="10.77" fill="#3C3B6E"/>`
        + [0, 1, 2].flatMap(r => [0, 1, 2, 3].map(c => `<circle cx="${1.8 + c * 2.8}" cy="${1.8 + r * 3.4}" r="0.55" fill="#fff"/>`)).join(''),
    GT: vStripes(['#4997D0', '#FFFFFF', '#4997D0']) + `<circle cx="15" cy="10" r="2" fill="#6CA342" opacity=".8"/>`,
    HN: hStripes(['#0073CF', '#FFFFFF', '#0073CF']) + [[15, 10], [12, 8.5], [18, 8.5], [12, 11.5], [18, 11.5]].map(([x, y]) => star(x, y, 0.9, '#0073CF')).join(''),
    NI: hStripes(['#0067C6', '#FFFFFF', '#0067C6']) + `<polygon points="15,7.8 17.2,11.6 12.8,11.6" fill="#2BA84A" opacity=".8"/>`,
    PA: `<rect width="${W}" height="${H}" fill="#FFFFFF"/><rect x="15" width="15" height="10" fill="#DA121A"/><rect y="10" width="15" height="10" fill="#072357"/>` + star(7.5, 5, 2.4, '#072357') + star(22.5, 15, 2.4, '#DA121A'),
    PY: hStripes(['#D52B1E', '#FFFFFF', '#0038A8']) + `<circle cx="15" cy="10" r="1.8" fill="none" stroke="#2E7D32" stroke-width=".7"/>`,
    PE: vStripes(['#D91023', '#FFFFFF', '#D91023']),
    DO: `<rect width="${W}" height="${H}" fill="#FFFFFF"/><rect width="12.5" height="8" fill="#002D62"/><rect x="17.5" width="12.5" height="8" fill="#CE1126"/><rect y="12" width="12.5" height="8" fill="#CE1126"/><rect x="17.5" y="12" width="12.5" height="8" fill="#002D62"/>`,
    UY: hStripes(Array.from({ length: 9 }, (_, i) => (i % 2 ? '#0038A8' : '#FFFFFF'))) + `<rect width="11" height="11.1" fill="#FFFFFF"/><circle cx="5.5" cy="5.5" r="2.6" fill="#FCD116"/>`,
};

/** SVG de la bandera (con borde suave para que la blanca se vea sobre fondo claro). */
export function flagSvg(iso) {
    const body = FLAGS[iso] || `<rect width="${W}" height="${H}" fill="#CCC"/>`;
    return `<svg class="flag" viewBox="0 0 ${W} ${H}" width="24" height="16" aria-hidden="true"><clipPath id="fc-${iso}"><rect width="${W}" height="${H}" rx="2"/></clipPath><g clip-path="url(#fc-${iso})">${body}</g><rect x=".5" y=".5" width="${W - 1}" height="${H - 1}" rx="2" fill="none" stroke="rgba(0,0,0,.18)"/></svg>`;
}
