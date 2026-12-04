/* =========================================================
   LukApp · i18n.js
   Idioma del panel. La interfaz está escrita en español; si el
   usuario elige English en Configuración › Apariencia, este módulo
   traduce los textos de la página (y los que aparecen después:
   ventanas, avisos, tablas) usando el diccionario de abajo.
   Los datos que escribe el usuario no se traducen.
   ========================================================= */
import { prefs } from './prefs.js';

const EN = {
    // Navegación y estructura
    'PRINCIPAL': 'MAIN', 'Dashboard': 'Dashboard', 'Movimientos': 'Transactions', 'Estadísticas': 'Statistics', 'Metas': 'Goals',
    'Configuración': 'Settings', 'Cerrar sesión': 'Log out', 'Navegación principal': 'Main navigation', 'Abrir menú': 'Open menu',
    'Panel financiero': 'Financial dashboard', 'PANEL FINANCIERO': 'FINANCIAL DASHBOARD', 'Buscar en LukApp...': 'Search LukApp...',
    'Ver notificaciones': 'View notifications', 'Cambiar tema': 'Change theme', 'Cambiar a tema oscuro': 'Switch to dark theme',
    'Cambiar a tema claro': 'Switch to light theme', 'Abrir configuración': 'Open settings', 'Usuario': 'User', 'Administrador': 'Administrator',
    'Cerrar': 'Close', 'Cancelar': 'Cancel', 'Guardar': 'Save', 'Guardar cambios': 'Save changes', 'Editar': 'Edit', 'Eliminar': 'Delete',
    'Acciones': 'Actions', 'Mostrar': 'Show', 'Ocultar': 'Hide', 'Todo': 'All', 'Todos': 'All', 'Ver todos →': 'View all →', 'Ver todas →': 'View all →',
    'Ir al Dashboard': 'Go to Dashboard', 'Guardando...': 'Saving...', 'Actualizando...': 'Updating...', '¡Guardado!': 'Saved!',
    'LukApp - Dashboard': 'LukApp - Dashboard', 'LukApp - Movimientos': 'LukApp - Transactions', 'LukApp - Estadísticas': 'LukApp - Statistics',
    'LukApp - Metas': 'LukApp - Goals', 'Configuración · LukApp': 'Settings · LukApp',

    // Notificaciones
    'Notificaciones': 'Notifications', 'Marcar leídas': 'Mark as read', 'No tienes notificaciones.': 'You have no notifications.',
    'Nuevo gasto': 'New expense', 'Nuevo ingreso': 'New income', 'Meta alcanzada': 'Goal reached', 'Alerta de gasto': 'Spending alert',
    'Bienvenido a LukApp': 'Welcome to LukApp', 'Cuenta recuperada': 'Account recovered', 'Contraseña restablecida': 'Password reset',
    'Tu panel financiero ya está listo para usar.': 'Your financial dashboard is ready to use.',
    'Tu panel financiero ya está listo. Empieza registrando tu primer movimiento.': 'Your financial dashboard is ready. Start by adding your first transaction.',
    'Tu cuenta y todos tus datos fueron restaurados.': 'Your account and all your data were restored.',
    'Un administrador restauró tu cuenta y todos tus datos.': 'An administrator restored your account and all your data.',
    'Un administrador restableció tu contraseña. Cámbiala en Configuración › Seguridad.': 'An administrator reset your password. Change it in Settings › Security.',

    // Dashboard
    'SALDO TOTAL': 'BALANCE', 'INGRESOS': 'INCOME', 'GASTOS': 'EXPENSES', 'AHORRADO EN METAS': 'SAVED IN GOALS',
    'Total histórico': 'All-time total', 'Agregar movimiento': 'Add transaction', 'Actividad reciente': 'Recent activity',
    'ACTIVIDAD RECIENTE': 'RECENT ACTIVITY', 'Últimos movimientos': 'Latest transactions', 'Análisis': 'Analysis', 'ANÁLISIS': 'ANALYSIS',
    'Tendencia de gastos': 'Spending trend', 'Total de gastos registrados': 'Total recorded expenses', 'Cargando tendencia...': 'Loading trend...',
    'Planificación': 'Planning', 'PLANIFICACIÓN': 'PLANNING', 'Metas activas': 'Active goals', 'No hay metas activas.': 'No active goals.',
    'No hay movimientos registrados.': 'No transactions recorded.', 'Resumen financiero': 'Financial summary', 'Métricas financieras': 'Financial metrics',

    // Movimientos
    'Registro financiero': 'Financial record', 'REGISTRO FINANCIERO': 'FINANCIAL RECORD', 'Nuevo movimiento': 'New transaction',
    'Exportar CSV': 'Export CSV', 'Exportar PDF': 'Export PDF', 'Ingresos totales': 'Total income', 'Gastos totales': 'Total expenses',
    'Balance del periodo': 'Period balance', 'Ingresos': 'Income', 'Gastos': 'Expenses', 'Buscar movimiento...': 'Search transactions...',
    'Filtros de movimientos': 'Transaction filters', 'Tabla de movimientos': 'Transactions table', 'Resumen de movimientos': 'Transactions summary',
    'Seleccionar todos': 'Select all', 'DESCRIPCIÓN': 'DESCRIPTION', 'CATEGORÍA': 'CATEGORY', 'FECHA': 'DATE', 'MONTO': 'AMOUNT', 'ESTADO': 'STATUS',
    'completado': 'completed', 'pendiente': 'pending', 'cancelado': 'cancelled', 'No se encontraron movimientos.': 'No transactions found.',
    'Agregar movimiento ': 'Add transaction', 'Editar movimiento': 'Edit transaction', '↑ Ingreso': '↑ Income', '↓ Gasto': '↓ Expense',
    'DESCRIPCIÓN ': 'DESCRIPTION', 'Ej. Supermercado La Colonia...': 'E.g. Grocery store...', 'Registrar gasto': 'Add expense',
    'Registrar ingreso': 'Add income', 'Completa correctamente los datos del movimiento.': 'Please fill in the transaction details correctly.',
    'El monto debe ser mayor a 0.': 'The amount must be greater than 0.', 'No hay datos para exportar.': 'There is no data to export.',
    'PDF descargado.': 'PDF downloaded.', 'Ingreso registrado.': 'Income added.', 'Gasto registrado.': 'Expense added.',
    'Movimiento actualizado.': 'Transaction updated.', 'Movimiento eliminado.': 'Transaction deleted.',
    'No se encontraron movimientos para eliminar.': 'No transactions found to delete.', '¿Eliminar movimiento?': 'Delete transaction?',
    'Eliminar movimiento': 'Delete transaction', 'Movimientos financieros · LukApp': 'Financial transactions · LukApp',
    'Todos los movimientos': 'All transactions', 'Descripción': 'Description', 'Tipo': 'Type', 'Categoría': 'Category', 'Fecha': 'Date',
    'Monto': 'Amount', 'Estado': 'Status', 'Totales': 'Totals', 'ingreso': 'income', 'gasto': 'expense', 'búsqueda': 'search', 'registros': 'records', 'Solo ingresos': 'Income only', 'Solo gastos': 'Expenses only',

    // Categorías del sistema
    'Salario': 'Salary', 'Freelance': 'Freelance', 'Ventas': 'Sales', 'Inversiones': 'Investments', 'Otros ingresos': 'Other income',
    'Alimentación': 'Food', 'Vivienda': 'Housing', 'Transporte': 'Transport', 'Servicios': 'Utilities', 'Educación': 'Education',
    'Entretenimiento': 'Entertainment', 'Salud': 'Health', 'Otros gastos': 'Other expenses',

    // Estadísticas
    'Análisis financiero · Últimos 6 meses': 'Financial analysis · Last 6 months', 'INGRESO PROMEDIO': 'AVERAGE INCOME',
    'GASTO PROMEDIO': 'AVERAGE EXPENSE', 'TASA DE AHORRO': 'SAVINGS RATE', 'MEJOR MES': 'BEST MONTH', 'mensual': 'per month',
    'del ingreso': 'of income', 'Ingresos vs Gastos': 'Income vs Expenses', 'Comparativo histórico': 'Historical comparison',
    'Comparación entre ingresos y gastos': 'Income and expense comparison', 'Distribución de gastos': 'Expense breakdown',
    'Por categoría · Últimos 6 meses': 'By category · Last 6 months', 'Gastos por día': 'Spending by day', 'Gastos por categoría': 'Spending by category',
    'Gastos de los últimos 7 días': 'Spending in the last 7 days', 'Últimos 7 días': 'Last 7 days', 'Gastos del periodo': 'Expenses for the period',
    'Top categorías': 'Top categories', 'Gráficos principales': 'Main charts', 'Gráficos secundarios': 'Secondary charts',
    'Últimos 6 meses': 'Last 6 months', 'Último año': 'Last year', 'Todo el historial': 'All history',

    // Metas
    'Metas financieras': 'Financial goals', 'PLANIFICACIÓN FINANCIERA': 'FINANCIAL PLANNING', 'Planificación financiera': 'Financial planning',
    'Nueva meta': 'New goal', 'Ahorrado total': 'Total saved', 'Objetivo total': 'Total target', 'Progreso global': 'Overall progress',
    'Mis metas': 'My goals', 'Administra tus objetivos de ahorro.': 'Manage your savings goals.', 'Abonar': 'Add funds', 'Retirar': 'Withdraw',
    'Resumen financiero de metas': 'Goals financial summary', 'Crear nueva meta': 'Create new goal', 'Editar meta': 'Edit goal',
    'Crear meta': 'Create goal', 'Eliminar meta': 'Delete goal', 'ÍCONO': 'ICON', 'NOMBRE DE LA META': 'GOAL NAME', 'Ej. Celular Nuevo': 'E.g. New phone',
    'MONTO OBJETIVO': 'TARGET AMOUNT', 'AHORRO ACTUAL': 'CURRENT SAVINGS', 'FECHA LÍMITE': 'DEADLINE', 'Abonar a meta': 'Add funds to goal',
    'Retirar de meta': 'Withdraw from goal', '↑ Abonar': '↑ Add funds', '↓ Retirar': '↓ Withdraw', 'COMENTARIO (Opcional)': 'COMMENT (Optional)',
    'Ej. Ahorro quincena': 'E.g. Paycheck savings', 'Solo se permite un emoji.': 'Only one emoji is allowed.',
    '¿No está el que buscas? Escríbelo o pégalo (en Windows: tecla Windows + .)': "Can't find it? Type or paste it (on Windows: Windows key + .)",
    'Viajes': 'Travel', 'Hogar': 'Home', 'Vehículos': 'Vehicles', 'Tecnología': 'Technology', 'Estudio y trabajo': 'Study and work',
    'Salud y deporte': 'Health and sports', 'Familia y fiestas': 'Family and celebrations', 'Dinero': 'Money', 'Otros': 'Other',
    'Aún no tienes metas. Crea la primera desde “Nueva meta”.': 'You have no goals yet. Create your first one with “New goal”.',
    'Completa el nombre y un objetivo válido.': 'Enter a name and a valid target.', 'Monto inválido.': 'Invalid amount.',
    'Meta creada.': 'Goal created.', 'Meta actualizada.': 'Goal updated.', 'Meta eliminada.': 'Goal deleted.', 'Abono registrado.': 'Funds added.',
    'Retiro registrado.': 'Withdrawal recorded.', 'Cambios guardados.': 'Changes saved.', 'La fecha límite no puede estar en el pasado.': 'The deadline cannot be in the past.',
    'El ícono debe ser un emoji.': 'The icon must be an emoji.', 'El ahorro actual no puede ser mayor que el monto objetivo.': 'Current savings cannot be greater than the target amount.', 'Completada': 'Completed', '¡Meta cumplida!': 'Goal achieved!',

    // Configuración
    'Gestiona tu cuenta y preferencias': 'Manage your account and preferences', 'Perfil': 'Profile', 'Seguridad': 'Security', 'Apariencia': 'Appearance',
    'Información personal': 'Personal information', 'Actualiza tu foto y datos personales': 'Update your photo and personal details',
    'Cambiar foto': 'Change photo', 'JPG, PNG o GIF. Máx. 5 MB.': 'JPG, PNG or GIF. Max. 5 MB.', 'NOMBRE COMPLETO': 'FULL NAME',
    'Tu nombre completo': 'Your full name', 'CORREO ELECTRÓNICO': 'EMAIL', 'TELÉFONO': 'PHONE', 'OCUPACIÓN': 'OCCUPATION',
    'Ej. Desarrollador de Software': 'E.g. Software developer', 'Gestiona tu contraseña y accesos': 'Manage your password and access',
    'CONTRASEÑA ACTUAL': 'CURRENT PASSWORD', 'NUEVA CONTRASEÑA': 'NEW PASSWORD', 'CONFIRMAR CONTRASEÑA': 'CONFIRM PASSWORD',
    'Mínimo 6 caracteres': 'At least 6 characters', 'Indicativo del país': 'Country code', '· ¡Muy bien!': '· Great!', 'Mínimo 8, con letras y números': 'At least 8, with letters and numbers',
    'La contraseña debe tener mínimo 8 caracteres, con letras y números.': 'The password must have at least 8 characters, with letters and numbers.',
    'Contraseña actualizada correctamente. Se cerraron tus otras sesiones.': 'Password updated. Your other sessions were closed.', 'Repite tu nueva contraseña': 'Repeat your new password', 'Mostrar contraseña': 'Show password',
    'Actualizar contraseña': 'Update password', 'Zona de peligro': 'Danger zone', 'Eliminar cuenta': 'Delete account',
    'Podrás recuperarla iniciando sesión durante 30 días; después se borra definitivamente.': 'You can recover it by logging in within 30 days; after that it is permanently deleted.',
    'Controla qué avisos deseas recibir en la campana': 'Choose which alerts you want in the bell', 'Avisos en la aplicación': 'In-app alerts',
    'Notificaciones en la campana al registrar ingresos y gastos': 'Bell notifications when you add income or expenses',
    'Alertas de gastos inusuales': 'Unusual spending alerts', 'Notifica cuando detecte patrones atípicos': 'Notifies you when unusual patterns are detected',
    'Progreso de metas': 'Goal progress', 'Actualización al alcanzar hitos en tus metas': 'Updates when you reach goal milestones',
    'Personaliza la interfaz de LukApp': 'Customize the LukApp interface', 'TEMA': 'THEME', '☀️ Claro': '☀️ Light', '🌙 Oscuro': '🌙 Dark',
    '⚙️ Automático': '⚙️ Automatic', 'MONEDA': 'CURRENCY', 'IDIOMA': 'LANGUAGE', 'COP - Peso colombiano': 'COP - Colombian peso',
    'USD - Dólar americano': 'USD - US dollar', 'EUR - Euro': 'EUR - Euro', 'Español': 'Español', 'English': 'English',
    'Cambia el símbolo y el formato de todos los valores (no convierte montos).': 'Changes the symbol and format of all amounts (does not convert them).',
    'Idioma de tu panel financiero.': 'Language of your financial dashboard.', 'Preferencias guardadas.': 'Preferences saved.',
    '¿Eliminar cuenta?': 'Delete account?', 'Para confirmar escribe': 'To confirm, type', 'Sí, eliminar mi cuenta': 'Yes, delete my account',
    'Solo letras': 'Letters only', 'Tu cuenta, movimientos, metas y configuraciones dejarán de estar disponibles. Si fue un error, podrás': 'Your account, transactions, goals and settings will no longer be available. If it was a mistake, you can',
    'recuperarla iniciando sesión durante los próximos 30 días': 'recover it by logging in within the next 30 days', '; después se borrará definitivamente.': '; after that it will be permanently deleted.',
    'El nombre completo es obligatorio.': 'Full name is required.',
    'El nombre solo puede contener letras, espacios, guion o apóstrofo.': 'The name can only contain letters, spaces, hyphens or apostrophes.',
    'Ingresa un teléfono válido (solo números, mínimo 7 dígitos).': 'Enter a valid phone number (digits only, at least 7).',
    'El teléfono es obligatorio.': 'Phone number is required.', 'La imagen no debe superar los 5 MB.': 'The image must not exceed 5 MB.',
    'Perfil actualizado correctamente.': 'Profile updated successfully.', 'Foto de perfil actualizada.': 'Profile photo updated.',
    'Contraseña actualizada correctamente.': 'Password updated successfully.', 'La contraseña actual es incorrecta.': 'The current password is incorrect.',
    'La nueva contraseña debe ser diferente a la actual.': 'The new password must be different from the current one.',

    // Mensajes generales del servidor
    'Los datos enviados no son válidos.': 'The submitted data is not valid.', 'No tienes permisos para realizar esta acción.': "You don't have permission to do this.",
    'El recurso solicitado no existe.': 'The requested resource does not exist.', 'Ocurrió un error interno en el servidor.': 'An internal server error occurred.',
    'Demasiados intentos. Espera un momento e inténtalo de nuevo.': 'Too many attempts. Please wait a moment and try again.',
    'La sesión expiró. Recarga la página e inténtalo de nuevo.': 'Your session expired. Reload the page and try again.',
    'No autenticado. Inicia sesión para continuar.': 'Not authenticated. Log in to continue.', 'Sesión cerrada correctamente.': 'Logged out successfully.',
    'No se pudo conectar con el servidor. Verifica tu conexión.': 'Could not connect to the server. Check your connection.',
    'Notificación eliminada.': 'Notification deleted.', 'Notificaciones eliminadas.': 'Notifications deleted.',
    'Notificación marcada como leída.': 'Notification marked as read.', 'Todas las notificaciones fueron marcadas como leídas.': 'All notifications were marked as read.',
    'Selecciona una categoría.': 'Select a category.', 'Papelera': 'Trash', 'Papelera de movimientos': 'Transactions trash',
    'Papelera de metas': 'Goals trash', '🗑 Papelera de movimientos': '🗑 Transactions trash', '🗑 Papelera de metas': '🗑 Goals trash',
    'Ver lo eliminado en los últimos 30 días': 'See what you deleted in the last 30 days', 'Restaurar': 'Restore',
    'Borrar definitivamente': 'Delete forever', 'Vaciar papelera': 'Empty trash', 'Cargando...': 'Loading...',
    'No hay movimientos en la papelera.': 'There are no transactions in the trash.', 'No hay metas en la papelera.': 'There are no goals in the trash.',
    'Lo que elimines queda aquí 30 días. Después se borra solo.': 'What you delete stays here for 30 days. After that it is removed automatically.',
    'Movimiento restaurado.': 'Transaction restored.', 'Meta restaurada.': 'Goal restored.', 'Eliminado definitivamente.': 'Deleted forever.',
    'Movimiento enviado a la papelera. Puedes restaurarlo durante 30 días.': 'Transaction moved to the trash. You can restore it for 30 days.',
    'Meta enviada a la papelera. Puedes restaurarla durante 30 días.': 'Goal moved to the trash. You can restore it for 30 days.', 'No se pudo cargar el generador de PDF. Revisa tu conexión a internet.': 'Could not load the PDF generator. Check your internet connection.',
};

// Meses y días (etiquetas de los gráficos)
const MONTHS = { ene: 'Jan', feb: 'Feb', mar: 'Mar', abr: 'Apr', may: 'May', jun: 'Jun', jul: 'Jul', ago: 'Aug', sep: 'Sep', sept: 'Sep', oct: 'Oct', nov: 'Nov', dic: 'Dec' };
const DAYS = { lun: 'Mon', mar: 'Tue', mié: 'Wed', mie: 'Wed', jue: 'Thu', vie: 'Fri', sáb: 'Sat', sab: 'Sat', dom: 'Sun' };

// Textos con datos variables
const PATTERNS = [
    [/^Hola, (.+)$/, 'Hi, $1'],
    [/^Mostrando (\d+)-(\d+) de (\d+)$/, 'Showing $1-$2 of $3'],
    [/^Mostrando 0 de 0$/, 'Showing 0 of 0'],
    [/^(\d+) registros? encontrados?$/, (m, n) => `${n} ${n === '1' ? 'record' : 'records'} found`],
    [/^(\d+) metas? registradas?$/, (m, n) => `${n} ${n === '1' ? 'goal' : 'goals'} saved`],
    [/^(\d+) metas?$/, (m, n) => `${n} ${n === '1' ? 'goal' : 'goals'}`],
    [/^(\d+) seleccionados?$/, '$1 selected'],
    [/^Faltan (.+)$/, '$1 left'],
    [/^de (.+)$/, 'of $1'],
    [/^Límite: (.+)$/, 'Deadline: $1'],
    [/^Sin fecha límite$/, 'No deadline'],
    [/^(.+) ingresados$/, '$1 earned'],
    [/^([↑↓]) ([\d.,]+)% ahorro$/, '$1 $2% savings'],
    [/^Ver más emojis \((\d+)\)$/, 'More emojis ($1)'],
    [/^Abonar a (.+)$/, 'Add funds to $1'],
    [/^Retirar de (.+)$/, 'Withdraw from $1'],
    [/^Ícono (.+)$/, 'Icon $1'],
    [/^Has alcanzado tu meta "(.+)"\.$/, 'You reached your goal "$1".'],
    [/^Tus gastos en (.+) este mes \((.+)\) superan tu promedio habitual\.$/, (m, c, v) => `Your ${tr(c) ?? c} spending this month (${v}) is above your usual average.`],
    [/^No puedes retirar más de lo ahorrado \((.+)\)\.$/, 'You cannot withdraw more than you have saved ($1).'],
    [/^(\d+) movimientos? eliminados?\.$/, (m, n) => `${n} ${n === '1' ? 'transaction' : 'transactions'} deleted.`],
    [/^Página (\d+) de (\d+)$/, 'Page $1 of $2'],
    [/^Eliminado el (.+) · queda(n?) (\d+) días?$/, (m, d, n, k) => `Deleted on ${d} · ${k} ${k === '1' ? 'day' : 'days'} left`],
    [/^(\d+) movimientos? enviados? a la papelera\.$/, (m, n) => `${n} ${n === '1' ? 'transaction' : 'transactions'} moved to the trash.`],
    [/^(\d+) elementos? eliminados? definitivamente\.$/, (m, n) => `${n} ${n === '1' ? 'item' : 'items'} deleted forever.`],
    [/^Seguridad: (Débil|Media|Segura)$/, (m, l) => `Strength: ${{ Débil: 'Weak', Media: 'Medium', Segura: 'Strong' }[l]}`],
    [/^El número de (.+) tiene (\d+) dígitos\.$/, 'A phone number from $1 has $2 digits.'],
    [/^· (.+)\.$/, (m, list) => {
        const TIPS = { 'usa al menos 8 caracteres': 'use at least 8 characters', 'agrega letras': 'add letters', 'agrega números': 'add numbers',
            'agrega mayúsculas': 'add uppercase letters', 'agrega un símbolo (! # $ ...)': 'add a symbol (! # $ ...)',
            'evita palabras o números muy usados': 'avoid common words or numbers', 'evita repetir el mismo carácter': 'avoid repeating the same character' };
        const parts = list.split(', ').map(t => TIPS[t.toLowerCase()]);
        if (parts.some(x => !x)) return null;
        const out = parts.join(', ');
        return `· ${out.charAt(0).toUpperCase()}${out.slice(1)}.`;
    }],
    [/^(.+): (US\$|\$|€)(.+)$/, null], // "Netflix: -$ 29.348." es un dato del usuario: no se toca
    [/^([a-záéíóú]{3,4})\.?$/i, m => {
        const k = m.toLowerCase().replace('.', '');
        const out = MONTHS[k] || DAYS[k];
        return out ? (m[0] === m[0].toUpperCase() ? out : out.toLowerCase()) : null;
    }],
];

/** Traduce un texto (o devuelve null si no hay traducción). */
export function tr(text) {
    const key = String(text ?? '').replace(/\s+/g, ' ').trim();
    if (!key) return null;
    if (Object.prototype.hasOwnProperty.call(EN, key)) return EN[key];
    for (const [re, rep] of PATTERNS) {
        const m = key.match(re);
        if (!m) continue;
        if (rep === null) return null;
        const out = typeof rep === 'function' ? rep(...m) : key.replace(re, rep);
        if (out) return out;
    }
    if (key.includes(' · ')) {
        const parts = key.split(' · ');
        const done = parts.map(p => tr(p) ?? p);
        if (done.some((p, i) => p !== parts[i])) return done.join(' · ');
    }
    return null;
}

/** Para textos que el código dibuja en gráficos (canvas): t('Ingresos') -> 'Income' en inglés. */
export function t(text) {
    return isEnglish() ? (tr(text) ?? text) : text;
}

export function isEnglish() {
    return prefs().language === 'en';
}

const ATTRS = ['placeholder', 'title', 'aria-label'];

function translateTextNode(node) {
    const parent = node.parentElement;
    if (!parent || parent.closest('script, style, textarea, [data-no-translate]')) return;
    const original = node.nodeValue;
    const out = tr(original);
    if (out && out !== original.trim()) {
        node.nodeValue = original.replace(original.trim(), out);
    }
}

function translateElement(el) {
    if (el.nodeType !== 1 || el.closest('[data-no-translate]')) return;
    ATTRS.forEach(a => {
        const v = el.getAttribute(a);
        const out = v && tr(v);
        if (out && out !== v) el.setAttribute(a, out);
    });
}

function translateTree(root) {
    if (root.nodeType === 3) return translateTextNode(root);
    if (root.nodeType !== 1) return;
    translateElement(root);
    root.querySelectorAll('*').forEach(translateElement);
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) translateTextNode(walker.currentNode);
}

function start() {
    document.documentElement.lang = 'en';
    const titleOut = tr(document.title);
    if (titleOut) document.title = titleOut;
    translateTree(document.body);

    new MutationObserver(mutations => {
        for (const m of mutations) {
            if (m.type === 'characterData') translateTextNode(m.target);
            else if (m.type === 'attributes') translateElement(m.target);
            else m.addedNodes.forEach(translateTree);
        }
    }).observe(document.body, { subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: ATTRS });
}

if (isEnglish()) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
}
