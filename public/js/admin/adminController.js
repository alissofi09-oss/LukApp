/* =========================================================
   LukApp · adminController.js
   Maneja la lógica del Backoffice y sincronización de datos.
   ========================================================= */
import { verifyAdminAccess, getGlobalKPIs, getUsers, getUsersSummary, getUserDetails, setUserBlocked, resetUserData, resetUserPassword, deleteUser, restoreUser, forceDeleteUser, getGlobalStats, getSystemMetrics } from './adminModel.js';
import { setupAdminNavigation, renderKPIs, renderUsersSummary, renderUsersFilter, renderUsersTable, renderUsersPagination, openAdminModal, renderSystemMetrics, renderAdminCharts, escapeHTML } from './adminView.js';
import { errorMessage } from '../services/apiClient.js';
import { route } from '../core/session.js';
import { toastSuccess, toastError } from '../components/toast.js';
import { getCurrentUser } from '../core/session.js';
import { api } from '../services/apiClient.js';
import { initStrengthMeters } from '../core/passwordStrength.js';
import { initInputFilters } from '../core/inputFilters.js';

/* ---------- Permisos del rol de administración (el servidor los vuelve a validar) ---------- */
const me = () => getCurrentUser() || {};
const can = permission => (me().permissions || []).includes(permission);
/** ¿Puede actuar sobre esta cuenta? Nunca sobre sí mismo ni sobre un supremo; sobre otros admins solo el supremo. */
const canManage = target => String(target.id) !== String(me().id) && target.admin_role !== 'super'
    && (!target.admin_role || me().admin_role === 'super');


const state = { query: '', page: 1, status: '', sort: 'recientes', users: [], meta: null };
let searchTimer = null;

document.addEventListener('DOMContentLoaded', initializeAdmin);

// Sincronización Global
['lukapp:user-blocked', 'lukapp:user-unblocked', 'lukapp:user-deleted', 'lukapp:user-restored', 'lukapp:user-reset', 'lukapp:admin-updated']
    .forEach(evt => document.addEventListener(evt, refreshAllData));

function initializeAdmin() {
    if (!verifyAdminAccess()) {
        window.location.replace(route('dashboard'));
        return;
    }

    setupAdminNavigation((section) => {
        // Al mostrar la pestaña de estadísticas el canvas ya tiene dimensiones reales
        if (section === 'estadisticas') {
            setTimeout(() => loadCharts(), 50);
        }
    });

    applyPermissions();
    setupConfig();
    refreshAllData();

    // Buscador (en servidor)
    document.querySelector('.admin-search-input')?.addEventListener('input', (e) => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            state.query = e.target.value.trim();
            state.page = 1;
            loadUsers();
        }, 300);
    });

    // Filtros por estado (pestañas y tarjetas de resumen)
    document.querySelectorAll('.users-filter-tab, .users-summary-card').forEach(el => {
        el.addEventListener('click', () => setStatusFilter(el.dataset.status || ''));
    });

    document.getElementById('adminUsersSort')?.addEventListener('change', (e) => {
        state.sort = e.target.value;
        state.page = 1;
        loadUsers();
    });

    // Paginación de usuarios
    document.getElementById('adminUsersPrev')?.addEventListener('click', () => { state.page--; loadUsers(); });
    document.getElementById('adminUsersNext')?.addEventListener('click', () => { state.page++; loadUsers(); });
}

function setStatusFilter(status) {
    state.status = status;
    state.page = 1;
    renderUsersFilter(status);
    loadUsers();
}

async function refreshAllData() {
    const jobs = [];
    if (can('dashboard.view')) jobs.push(loadKPIs());
    if (can('users.view')) jobs.push(loadUsersSummary(), loadUsers());
    if (can('system.view')) jobs.push(loadSystem());
    if (can('stats.view')) jobs.push(loadCharts());
    if (can('admins.manage')) jobs.push(loadTeam());
    await Promise.all(jobs);
}

/** Oculta del menú las secciones que el rol no puede ver. */
function applyPermissions() {
    const needs = { usuarios: 'users.view', estadisticas: 'stats.view', sistema: 'system.view' };
    Object.entries(needs).forEach(([section, permission]) => {
        if (!can(permission)) document.querySelector(`[data-target="${section}"]`)?.closest('.nav-item')?.remove();
    });
}

/* ---------- Configuración: mi cuenta y equipo de administración ---------- */
function setupConfig() {
    initInputFilters();
    initStrengthMeters();

    document.getElementById('adminProfileForm')?.addEventListener('submit', async event => {
        event.preventDefault();
        const name = document.getElementById('adminName').value.trim();
        if (!name) return toastError('Escribe tu nombre.');
        try {
            const res = await api.put('/profile', { name, phone: me().phone || null, occupation: me().occupation || null });
            document.querySelectorAll('.user-name').forEach(el => { el.textContent = name; });
            toastSuccess(res.message || 'Nombre actualizado.');
        } catch (error) { toastError(errorMessage(error)); }
    });

    document.getElementById('adminPasswordForm')?.addEventListener('submit', async event => {
        event.preventDefault();
        const current = document.getElementById('adminCurrentPassword').value;
        const password = document.getElementById('adminNewPassword').value;
        const confirmation = document.getElementById('adminConfirmPassword').value;
        if (password.length < 8 || !/\p{L}/u.test(password) || !/\d/.test(password)) return toastError('La contraseña debe tener mínimo 8 caracteres, con letras y números.');
        if (password !== confirmation) return toastError('Las contraseñas no coinciden.');
        try {
            const res = await api.put('/profile/password', { current_password: current, password, password_confirmation: confirmation });
            event.target.reset();
            event.target.querySelector('[data-strength-meter]')?.dispatchEvent(new Event('input'));
            toastSuccess(res.message);
        } catch (error) { toastError(errorMessage(error)); }
    });

    document.getElementById('teamAddForm')?.addEventListener('submit', async event => {
        event.preventDefault();
        const email = document.getElementById('teamEmail').value.trim();
        if (!email) return toastError('Escribe el correo de la persona.');
        await saveTeamRole(email, document.getElementById('teamRole').value);
        document.getElementById('teamEmail').value = '';
    });
}

let roleCatalog = [];

async function loadTeam() {
    try {
        const res = await api.get('/admin/team');
        roleCatalog = res.roles || [];
        renderTeam(res.data || []);
    } catch (error) { toastError(errorMessage(error)); }
}

function renderTeam(admins) {
    const body = document.getElementById('teamTableBody');
    if (!body) return;
    body.innerHTML = admins.map(a => {
        const self = String(a.id) === String(me().id);
        const options = roleCatalog.map(r => `<option value="${r.role}" ${r.role === a.admin_role ? 'selected' : ''}>${escapeHTML(r.label)}</option>`).join('');
        return `<tr>
            <td><div class="user-cell-info"><span class="user-cell-name">${escapeHTML(a.name)}${self ? ' <small class="text-muted">(tú)</small>' : ''}</span><span class="user-cell-email">${escapeHTML(a.email)}</span></div></td>
            <td>${self ? `<span class="role-badge role-${escapeHTML(a.admin_role)}">${escapeHTML(a.admin_role_label)}</span>`
                : `<select class="team-role-select" data-email="${escapeHTML(a.email)}" aria-label="Rol de ${escapeHTML(a.name)}">${options}</select>`}</td>
            <td class="text-right">${self ? '' : `<button type="button" class="admin-action-btn is-danger" data-team-remove="${escapeHTML(a.email)}">Quitar rol</button>`}</td>
        </tr>`;
    }).join('') || '<tr><td colspan="3" class="users-empty">No hay administradores.</td></tr>';

    body.querySelectorAll('.team-role-select').forEach(select => {
        select.addEventListener('change', () => saveTeamRole(select.dataset.email, select.value));
    });
    body.querySelectorAll('[data-team-remove]').forEach(btn => {
        btn.addEventListener('click', () => {
            openAdminModal('Quitar rol de administración', `<p>${escapeHTML(btn.dataset.teamRemove)} dejará de ver el panel de administración. Su cuenta y sus finanzas siguen igual.</p>`,
                () => saveTeamRole(btn.dataset.teamRemove, null), 'Quitar rol', true);
        });
    });
}

async function saveTeamRole(email, adminRole) {
    try {
        const res = await api.put('/admin/team', { email, admin_role: adminRole });
        toastSuccess(res.message);
        await Promise.all([loadTeam(), can('users.view') ? loadUsers() : null]);
    } catch (error) {
        toastError(errorMessage(error));
        loadTeam();
    }
}

async function loadUsersSummary() {
    try { renderUsersSummary(await getUsersSummary()); } catch (error) { toastError(errorMessage(error)); }
}

async function loadKPIs() {
    try { renderKPIs(await getGlobalKPIs()); } catch (error) { toastError(errorMessage(error)); }
}

async function loadUsers() {
    try {
        const { users, meta } = await getUsers({ query: state.query, page: state.page, status: state.status, sort: state.sort });
        if (!users.length && meta.current_page > 1) {
            state.page = meta.last_page;
            return loadUsers();
        }
        state.users = users;
        state.meta = meta;
        renderUsersTable(users, handleUserAction, { trash: state.status === 'eliminado', can, canManage });
        renderUsersPagination(meta);
    } catch (error) {
        toastError(errorMessage(error));
    }
}

async function loadSystem() {
    try {
        renderSystemMetrics(await getSystemMetrics());
    } catch (error) {
        toastError(errorMessage(error));
    }
}

async function loadCharts() {
    try { renderAdminCharts(await getGlobalStats()); } catch (error) { toastError(errorMessage(error)); }
}

async function runAction(action, eventName) {
    try {
        const res = await action();
        toastSuccess(res.message);
        document.dispatchEvent(new CustomEvent(eventName));
    } catch (error) {
        toastError(errorMessage(error));
    }
}

async function handleUserAction(action, userId) {
    const user = state.users.find(u => String(u.id) === String(userId));
    if (!user) return;

    if (['block', 'delete', 'reset', 'password'].includes(action) && !canManage(user)) {
        openAdminModal('Acción Denegada', '<p>Esta cuenta es una cuenta protegida del sistema. No puede ser alterada.</p>');
        return;
    }

    if (action === 'view') {
        let details;
        try {
            details = await getUserDetails(userId);
        } catch (error) {
            toastError(errorMessage(error));
            return;
        }

        const themeStr = details.settings?.appearance?.theme || 'light';
        const dateAccess = details.last_access_at ? new Date(details.last_access_at).toLocaleString('es-CO') : 'Nunca';
        const dateReg = details.created_at ? new Date(details.created_at).toLocaleDateString('es-CO') : 'Desconocida';

        const content = `
            <div style="display:flex; flex-direction:column; gap:16px; text-align:left;">
                <div style="background:var(--bg-muted); padding:16px; border-radius:8px;">
                    <h3 style="margin-bottom:4px; font-size:16px;">${escapeHTML(details.name || 'Usuario')}</h3>
                    <p class="text-muted" style="font-size:13px;">${escapeHTML(details.email)} · Rol: ${escapeHTML(details.role)}</p>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; font-size:12px;">
                    <div style="border:1px solid var(--border-color); padding:12px; border-radius:8px;">
                        <span class="text-muted" style="display:block;">Registro:</span> <strong>${dateReg}</strong>
                    </div>
                    <div style="border:1px solid var(--border-color); padding:12px; border-radius:8px;">
                        <span class="text-muted" style="display:block;">Último acceso:</span> <strong>${dateAccess}</strong>
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; font-size:12px; text-align:center;">
                    <div style="background:var(--bg-surface); border:1px solid var(--border-color); padding:12px; border-radius:8px;">
                        <strong style="font-size:18px;">${Number(details.movementsCount)}</strong><br><span class="text-muted">Movimientos</span>
                    </div>
                    <div style="background:var(--bg-surface); border:1px solid var(--border-color); padding:12px; border-radius:8px;">
                        <strong style="font-size:18px;">${Number(details.goalsCount)}</strong><br><span class="text-muted">Metas</span>
                    </div>
                    <div style="background:var(--bg-surface); border:1px solid var(--border-color); padding:12px; border-radius:8px;">
                        <strong style="font-size:18px;">${Number(details.notifsCount)}</strong><br><span class="text-muted">Notifs</span>
                    </div>
                </div>
                <div style="border:1px solid var(--border-color); padding:12px; border-radius:8px; font-size:12px;">
                    <span class="text-muted" style="display:block;">Tema UI:</span> <strong>${escapeHTML(themeStr.toUpperCase())}</strong>
                </div>
                ${can('users.reset_data') && canManage(user) ? '<button class="btn-danger-outline" id="btnResetData" style="margin-top:8px;">Resetear datos (Conserva cuenta)</button>' : ''}
            </div>
        `;
        openAdminModal('Detalles de Usuario', content);

        setTimeout(() => {
            document.getElementById('btnResetData')?.addEventListener('click', () => {
                if (confirm('¿Eliminar todos los movimientos, metas y notificaciones de este usuario?')) {
                    document.querySelector('.modal-overlay')?.remove();
                    runAction(() => resetUserData(userId), 'lukapp:user-reset');
                }
            });
        }, 50);
    }

    if (action === 'block') {
        const isBlocked = user.blocked;
        const msg = isBlocked ? '¿Restaurar el acceso de este usuario?' : '¿Suspender cuenta? El usuario no podrá iniciar sesión.';
        openAdminModal('Seguridad de Cuenta', `<p>${msg}</p>`, () => {
            runAction(() => setUserBlocked(userId, !isBlocked), isBlocked ? 'lukapp:user-unblocked' : 'lukapp:user-blocked');
        }, isBlocked ? 'Desbloquear' : 'Bloquear', !isBlocked);
    }

    if (action === 'delete') {
        openAdminModal('Enviar a la papelera', `<p>La cuenta de <strong>${escapeHTML(user.name || 'este usuario')}</strong> dejará de tener acceso, pero conservará todos sus datos.</p><p class="text-muted" style="margin-top:8px;">Podrás restaurarla desde <strong>Papelera</strong> si fue un error.</p>`, () => {
            runAction(() => deleteUser(userId), 'lukapp:user-deleted');
        }, 'Eliminar', true);
    }

    if (action === 'password') {
        openAdminModal('Restablecer contraseña', `<p>Se creará una contraseña temporal para <strong>${escapeHTML(user.name || 'este usuario')}</strong> y se cerrarán sus sesiones abiertas.</p><p class="text-muted" style="margin-top:8px;">Úsalo cuando el usuario olvidó su contraseña.</p>`, async () => {
            try {
                const res = await resetUserPassword(userId);
                setTimeout(() => openAdminModal('Contraseña temporal',
                    `<p>Entrégale esta contraseña a <strong>${escapeHTML(user.name || 'el usuario')}</strong> y pídele que la cambie al entrar:</p>
                     <p style="margin:14px 0; padding:12px; border-radius:8px; background:var(--bg-muted); font-family:monospace; font-size:20px; text-align:center; user-select:all;">${escapeHTML(res.temporary_password)}</p>
                     <p class="text-muted">No se volverá a mostrar.</p>`), 150);
                toastSuccess(res.message);
            } catch (error) {
                toastError(errorMessage(error));
            }
        }, 'Restablecer');
    }

    if (action === 'restore') {
        openAdminModal('Restaurar cuenta', `<p>¿Recuperar la cuenta de <strong>${escapeHTML(user.name || 'este usuario')}</strong> con todos sus movimientos y metas?</p>`, () => {
            runAction(() => restoreUser(userId), 'lukapp:user-restored');
        }, 'Restaurar');
    }

    if (action === 'force-delete') {
        openAdminModal('Borrar definitivamente', `<p>Se borrará <strong>todo el rastro</strong> de ${escapeHTML(user.name || 'este usuario')}: cuenta, movimientos, metas y preferencias.</p><p style="margin-top:8px; color:var(--danger-color); font-weight:700;">Esta acción no se puede deshacer.</p>`, () => {
            runAction(() => forceDeleteUser(userId), 'lukapp:user-deleted');
        }, 'Borrar definitivamente', true);
    }
}
