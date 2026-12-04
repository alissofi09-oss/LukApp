/* =========================================================
   LukApp · adminView.js
   Maneja la UI del Backoffice.
   ========================================================= */
export function setupAdminNavigation(onChange) {
    const navButtons = document.querySelectorAll('.nav-link-btn');
    navButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            document.querySelectorAll('.admin-section, .nav-item').forEach(el => {
                el.classList.remove('active');
            });
            e.currentTarget.closest('.nav-item').classList.add('active');
            document.getElementById(`section-${e.currentTarget.dataset.target}`).classList.add('active');
            
            const title = e.currentTarget.querySelector('span:not(.nav-icon)').textContent;
            document.getElementById('topbarTitleDynamic').textContent = title;
            
            if (window.innerWidth <= 900) document.getElementById('sidebar')?.classList.remove('is-open');
            onChange(e.currentTarget.dataset.target);
        });
    });
}

export function renderKPIs(kpis) {
    document.getElementById('mockUsers').textContent = kpis.totalUsers;
    document.getElementById('mockMovements').textContent = kpis.totalMovements;
    document.getElementById('mockGoals').textContent = kpis.totalGoals;
    document.getElementById('mockNotifications').textContent = kpis.totalNotifs;
}

const fmtDate = (iso, withTime = false) => {
    if (!iso) return '—';
    const d = new Date(iso);
    return withTime
        ? d.toLocaleString('es-CO', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
        : d.toLocaleDateString('es-CO', { day: '2-digit', month: 'short', year: 'numeric' });
};

function initialsOf(name) {
    return String(name || 'U').trim().split(/\s+/).slice(0, 2).map(p => p[0]).join('').toUpperCase() || 'U';
}

function daysLeft(iso) {
    if (!iso) return null;
    return Math.max(0, Math.ceil((new Date(iso) - Date.now()) / 86400000));
}

export function renderUsersSummary(summary) {
    const set = (id, value) => { const el = document.getElementById(id); if (el) el.textContent = value; };
    set('sumTotal', summary.total);
    set('sumActive', summary.active);
    set('sumBlocked', summary.blocked);
    set('sumTrashed', summary.trashed);
    set('sumNew', `+${summary.newThisMonth} este mes`);
    set('sumGrace', `Recuperables durante ${summary.graceDays} días`);
}

/** Marca el filtro activo en las pestañas y tarjetas. */
export function renderUsersFilter(status) {
    document.querySelectorAll('.users-filter-tab').forEach(tab => {
        tab.classList.toggle('active', tab.dataset.status === status);
    });
    document.querySelectorAll('.users-summary-card').forEach(card => {
        card.classList.toggle('active', card.dataset.status === status);
    });
    const note = document.getElementById('usersTrashNote');
    if (note) note.hidden = status !== 'eliminado';
}

export function renderUsersTable(users, onAction, { trash = false, can = () => true, canManage = () => true } = {}) {
    const thead = document.getElementById('adminUsersTableHead');
    const tbody = document.getElementById('adminUsersTableBody');
    if (!tbody) return;

    const columns = trash
        ? ['USUARIO', 'ELIMINADA', 'POR', 'SE BORRA EN', 'DATOS', 'ACCIONES']
        : ['USUARIO', 'REGISTRO', 'ÚLTIMO ACCESO', 'DATOS', 'ESTADO', 'ACCIONES'];
    if (thead) {
        thead.innerHTML = `<tr>${columns.map((c, i) => `<th${i === columns.length - 1 ? ' class="text-right"' : ''}>${c}</th>`).join('')}</tr>`;
    }

    if (users.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${columns.length}" class="users-empty">${trash ? 'La papelera está vacía.' : 'No se encontraron usuarios.'}</td></tr>`;
        return;
    }

    tbody.innerHTML = users.map(u => {
        const id = escapeHTML(u.id);
        const name = escapeHTML(u.name || 'Usuario');
        const email = escapeHTML(u.email || 'Sin correo');
        const avatar = u.avatar
            ? `<div class="user-avatar-sm" style="background-image:url('${escapeHTML(u.avatar)}')"></div>`
            : `<div class="user-avatar-sm">${escapeHTML(initialsOf(u.name))}</div>`;
        const userCell = `
            <td>
                <div class="user-cell">
                    ${avatar}
                    <div class="user-cell-info">
                        <span class="user-cell-name">${name}${u.admin_role_label ? ` <span class="role-badge role-${escapeHTML(u.admin_role)}">${escapeHTML(u.admin_role_label)}</span>` : ''}</span>
                        <span class="user-cell-email">${email}</span>
                    </div>
                </div>
            </td>`;
        const dataCell = `
            <td>
                <div class="user-data-counts">
                    <span title="Movimientos"><strong class="mono">${Number(u.movements_count ?? 0)}</strong> mov.</span>
                    <span title="Metas"><strong class="mono">${Number(u.goals_count ?? 0)}</strong> metas</span>
                </div>
            </td>`;

        if (trash) {
            const left = daysLeft(u.restorable_until);
            return `
                <tr class="is-trashed">
                    ${userCell}
                    <td class="text-muted">${fmtDate(u.deleted_at)}</td>
                    <td><span class="status-badge ${u.deleted_by_self ? 'status-self' : 'status-admin'}">${u.deleted_by_self ? 'El usuario' : 'Administrador'}</span></td>
                    <td><span class="days-left ${left <= 5 ? 'is-urgent' : ''}">${left} ${left === 1 ? 'día' : 'días'}</span></td>
                    ${dataCell}
                    <td class="text-right">
                        <div class="user-actions">
                            ${can('users.restore') ? `<button type="button" class="admin-action-btn is-primary" data-action="restore" data-id="${id}">↺ Restaurar</button>` : ''}
                            ${can('users.force_delete') ? `<button type="button" class="admin-action-btn is-danger" data-action="force-delete" data-id="${id}">Borrar definitivo</button>` : ''}
                        </div>
                    </td>
                </tr>`;
        }

        return `
            <tr>
                ${userCell}
                <td class="text-muted">${fmtDate(u.created_at)}</td>
                <td class="text-muted">${u.last_access_at ? fmtDate(u.last_access_at) : 'Nunca'}</td>
                ${dataCell}
                <td><span class="status-badge ${u.blocked ? 'status-blocked' : 'status-active'}">${u.blocked ? 'Bloqueado' : 'Activo'}</span></td>
                <td class="text-right">
                    <div class="user-actions">
                        <button type="button" class="admin-action-btn" data-action="view" data-id="${id}" title="Ver detalles">👁 Ver</button>
                        ${canManage(u) && can('users.block') ? `<button type="button" class="admin-action-btn" data-action="block" data-id="${id}" title="${u.blocked ? 'Desbloquear' : 'Bloquear'}">${u.blocked ? '🔓 Desbloquear' : '🔒 Bloquear'}</button>` : ''}
                        ${canManage(u) && can('users.reset_password') ? `<button type="button" class="admin-action-btn" data-action="password" data-id="${id}" title="Restablecer contraseña">🔑 Contraseña</button>` : ''}
                        ${canManage(u) && can('users.delete') ? `<button type="button" class="admin-action-btn is-danger" data-action="delete" data-id="${id}" title="Enviar a la papelera">🗑 Eliminar</button>` : ''}
                    </div>
                </td>
            </tr>`;
    }).join('');

    tbody.querySelectorAll('.admin-action-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const btnEl = e.currentTarget;
            onAction(btnEl.dataset.action, btnEl.dataset.id);
        });
    });
}

export function renderUsersPagination(meta) {
    const info = document.getElementById('adminUsersPaginationInfo');
    const prev = document.getElementById('adminUsersPrev');
    const next = document.getElementById('adminUsersNext');
    if (info) info.textContent = meta.total ? `Mostrando ${meta.from}-${meta.to} de ${meta.total} cuentas` : 'Sin resultados';
    if (prev) prev.disabled = meta.current_page <= 1;
    if (next) next.disabled = meta.current_page >= meta.last_page;
}

// Modal Genérico Administrativo Perfeccionado
export function openAdminModal(title, contentHTML, onConfirm = null, confirmText = 'Confirmar', isDanger = false) {
    document.querySelector('.modal-overlay')?.remove();
    
    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    
    modal.innerHTML = `
        <div class="modal" role="dialog" aria-modal="true">
            <div class="modal__header">
                <h2 class="modal__title">${title}</h2>
                <button type="button" class="modal__close" id="btnCloseModal" title="Cerrar">×</button>
            </div>
            <div class="modal__body">
                ${contentHTML}
                ${onConfirm ? `
                    <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:32px;">
                        <button class="btn-secondary" id="btnCancelModal">Cancelar</button>
                        <button class="btn-primary" style="${isDanger ? 'background:var(--danger-color); color:#fff; border:none;' : ''}" id="btnConfirmModal">${confirmText}</button>
                    </div>
                ` : ''}
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);

    modal.querySelector('#btnCloseModal').addEventListener('click', () => modal.remove());
    modal.querySelector('#btnCancelModal')?.addEventListener('click', () => modal.remove());
    modal.addEventListener('click', (e) => { if (e.target === modal) modal.remove(); });
    
    if (onConfirm) {
        modal.querySelector('#btnConfirmModal').addEventListener('click', () => {
            onConfirm();
            modal.remove();
        });
    }
}

export function renderSystemMetrics(metrics) {
    const db = metrics.database || {};
    const dbOk = db.status === 'ok';
    const dbStatus = document.getElementById('systemDbStatus');
    const dbIcon = document.getElementById('systemDbIcon');
    if (dbStatus) dbStatus.textContent = dbOk ? `${String(db.driver).toUpperCase()} · ${db.name} · ${db.tables} tablas` : 'Sin conexión con la base de datos';
    if (dbIcon) { dbIcon.className = `system-icon ${dbOk ? 'success' : 'warning'}`; dbIcon.textContent = dbOk ? '✓' : '!'; }

    const version = document.getElementById('systemVersion');
    if (version && metrics.version) version.textContent = `LukApp Core v${metrics.version.app} · Laravel ${metrics.version.laravel} · PHP ${metrics.version.php}`;

    const storage = document.getElementById('systemStorage');
    if (storage) storage.textContent = db.sizeKB !== null && db.sizeKB !== undefined ? `Aprox. ${db.sizeKB} KB en MySQL` : 'No disponible';
}

let userChart = null; 
let transChart = null;

export function renderAdminCharts(stats) {
    if (typeof Chart === 'undefined') {
        console.warn('LukApp: Chart.js no está cargado. Revisa el <head> de pages/admin.blade.php');
        return;
    }

    const ctxU = document.getElementById('chartAdminUsers');
    const ctxT = document.getElementById('chartAdminTransactions');

    // Si los contenedores no existen en el DOM, no hacer nada
    if (!ctxU || !ctxT) return;

    // Destruir instancias previas para evitar "Memory Leaks" y solapamientos
    if (userChart) userChart.destroy();
    if (transChart) transChart.destroy();

    // 1. GRÁFICA: Crecimiento de Usuarios (Líneas)
    userChart = new Chart(ctxU, {
        type: 'line',
        data: { 
            labels: stats.userLabels, 
            datasets: [{ 
                label: 'Nuevos Usuarios', 
                data: stats.usersByMonth, 
                borderColor: '#E9BC36', // Amarillo de la marca
                backgroundColor: 'rgba(242, 201, 76, 0.18)',
                borderWidth: 2,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#E9BC36',
                pointRadius: 4,
                tension: 0.3, 
                fill: true 
            }] 
        },
        options: { 
            responsive: true, 
            maintainAspectRatio: false,
            plugins: { 
                legend: { display: false },
                tooltip: { backgroundColor: '#111', titleColor: '#fff', bodyColor: '#fff', padding: 10 }
            },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } },
                x: { grid: { display: false } }
            }
        }
    });

    // 2. GRÁFICA: Volumen de Transacciones (Barras)
    transChart = new Chart(ctxT, {
        type: 'bar',
        data: { 
            labels: ['Ingresos Glob.', 'Gastos Glob.'], 
            datasets: [{ 
                data: [stats.totalIncome, stats.totalExpense], 
                backgroundColor: ['#3E9B5F', '#D2553F'], // success-color y danger-color
                borderRadius: 6,
                barThickness: 40
            }] 
        },
        options: { 
            responsive: true, 
            maintainAspectRatio: false, 
            plugins: { 
                legend: { display: false },
                tooltip: { 
                    backgroundColor: '#111', 
                    padding: 10,
                    callbacks: {
                        label: (ctx) => ' ' + Number(ctx.raw).toLocaleString('es-CO', {style: 'currency', currency: 'COP', maximumFractionDigits: 0})
                    }
                }
            },
            scales: {
                y: { beginAtZero: true, grid: { color: '#F6EFDB' } },
                x: { grid: { display: false } }
            }
        }
    });
}

export function escapeHTML(str) { return String(str ?? '').replace(/[&<>'"]/g, tag => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'}[tag])); }