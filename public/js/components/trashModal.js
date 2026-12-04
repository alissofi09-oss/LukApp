/* =========================================================
   LukApp · trashModal.js
   Ventana "Papelera" de Movimientos y Metas: lo eliminado en los
   últimos 30 días se puede restaurar o borrar definitivamente.
   ========================================================= */
import { api, errorMessage } from '../services/apiClient.js';
import { formatMoney, formatDate } from '../core/prefs.js';
import { toastSuccess, toastError } from './toast.js';

const TEXT = {
    movements: { title: 'Papelera de movimientos', empty: 'No hay movimientos en la papelera.' },
    goals: { title: 'Papelera de metas', empty: 'No hay metas en la papelera.' },
};

const escapeHTML = v => String(v ?? '').replace(/[&<>'"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[c]));

function daysLeft(purgeAt) {
    return Math.max(0, Math.ceil((new Date(purgeAt) - Date.now()) / 86400000));
}

function itemHTML(type, item) {
    const left = daysLeft(item.purge_at);
    const meta = `Eliminado el ${formatDate(item.deleted_at)} · ${left === 1 ? 'queda 1 día' : `quedan ${left} días`}`;
    const main = type === 'movements'
        ? `<span class="trash-item__icon ${item.type === 'ingreso' ? 'is-income' : 'is-expense'}" aria-hidden="true">${item.type === 'ingreso' ? '↗' : '↘'}</span>
           <div class="trash-item__info"><strong>${escapeHTML(item.description)}</strong>
             <small>${escapeHTML(item.category)} · ${formatDate(item.date)}</small><small>${meta}</small></div>
           <span class="trash-item__amount ${item.type === 'ingreso' ? 'positive' : 'negative'}">${item.type === 'ingreso' ? '+' : '-'}${formatMoney(item.amount)}</span>`
        : `<span class="trash-item__icon" aria-hidden="true">${escapeHTML(item.icon || '🎯')}</span>
           <div class="trash-item__info"><strong>${escapeHTML(item.name)}</strong>
             <small>${formatMoney(item.saved)} de ${formatMoney(item.target)}</small><small>${meta}</small></div>`;

    return `<li class="trash-item" data-id="${Number(item.id)}">${main}
        <div class="trash-item__actions">
          <button type="button" class="btn-secondary btn-sm" data-trash="restore">Restaurar</button>
          <button type="button" class="btn-danger-outline btn-sm" data-trash="delete">Borrar definitivamente</button>
        </div></li>`;
}

/** Abre la papelera. onChange se llama cuando se restaura algo (para recargar la página). */
export async function openTrash(type, onChange = () => {}) {
    document.getElementById('trashModal')?.remove();

    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.id = 'trashModal';
    modal.innerHTML = `
      <div class="modal modal--trash" role="dialog" aria-modal="true" aria-labelledby="trashTitle">
        <div class="modal__header">
          <h2 class="modal__title" id="trashTitle">🗑 ${TEXT[type].title}</h2>
          <button type="button" class="modal__close" data-trash="close" aria-label="Cerrar">×</button>
        </div>
        <div class="modal__body">
          <p class="trash-note">Lo que elimines queda aquí 30 días. Después se borra solo.</p>
          <ul class="trash-list" id="trashList"><li class="trash-empty">Cargando...</li></ul>
          <div class="trash-footer" id="trashFooter" hidden>
            <button type="button" class="btn-danger-outline btn-sm" data-trash="empty">Vaciar papelera</button>
          </div>
        </div>
      </div>`;
    document.body.appendChild(modal);

    const list = modal.querySelector('#trashList');
    const footer = modal.querySelector('#trashFooter');
    const close = () => modal.remove();

    const load = async () => {
        try {
            const res = await api.get('/trash', { type });
            const items = res.data || [];
            list.innerHTML = items.length ? items.map(item => itemHTML(type, item)).join('') : `<li class="trash-empty">${TEXT[type].empty}</li>`;
            footer.hidden = items.length === 0;
        } catch (error) {
            list.innerHTML = `<li class="trash-empty">${escapeHTML(errorMessage(error))}</li>`;
        }
    };

    modal.addEventListener('click', async event => {
        if (event.target === modal) return close();
        const button = event.target.closest('[data-trash]');
        if (!button) return;
        const action = button.dataset.trash;
        if (action === 'close') return close();

        const id = button.closest('.trash-item')?.dataset.id;
        try {
            if (action === 'restore') {
                button.disabled = true;
                const res = await api.put(`/trash/${type}/${id}/restore`);
                toastSuccess(res.message);
                onChange();
            }
            if (action === 'delete') {
                if (!confirm('¿Borrar definitivamente? Esta acción no se puede deshacer.')) return;
                const res = await api.delete(`/trash/${type}/${id}`);
                toastSuccess(res.message);
            }
            if (action === 'empty') {
                if (!confirm('¿Vaciar la papelera? Todo lo que hay se borrará definitivamente.')) return;
                const res = await api.delete(`/trash?type=${type}`);
                toastSuccess(res.message);
            }
            await load();
        } catch (error) {
            button.disabled = false;
            toastError(errorMessage(error));
        }
    });

    await load();
}
