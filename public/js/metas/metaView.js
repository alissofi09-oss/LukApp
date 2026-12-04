/* =========================================================
    LukApp · metaView.js
    ========================================================= */
import { initMoneyInputs, normalizeMoneyFields } from '../core/moneyInput.js';
import { formatMoney, formatDate as fmtDate } from '../core/prefs.js';

export function renderSummary(summary, count) {
    setText('kpiAhorradoTotal', currency(summary.saved));
    setText('kpiObjetivoTotal', currency(summary.target));
    setText('kpiProgresoGlobal', `${summary.progress.toFixed(1)}%`);
    setText('metasSummaryText', `${count} ${count === 1 ? 'meta registrada' : 'metas registradas'}`);
}

export function renderGoals(goals) {
    const container = document.getElementById('metasGridContainer');
    if (!container) return;

    if (!goals.length) {
        container.innerHTML = '<div class="empty-state">Aún no tienes metas. Crea la primera desde “Nueva meta”.</div>';
        return;
    }

    let html = '';
    goals.forEach(goal => {
        // El texto puede pasar de 100%; la barra se limita a 100% para no desbordarse
        const percentageRaw = (Number(goal.saved) / Number(goal.target || 1)) * 100;
        const percentageText = percentageRaw.toFixed(0);
        const percentageWidth = Math.min(100, percentageRaw);
        const isCompleted = percentageRaw >= 100;
        const remaining = Math.max(0, Number(goal.target) - Number(goal.saved));

        html += `
        <article class="meta-card ${isCompleted ? 'meta-card--completed' : 'meta-card--primary'}">
            <header class="meta-card__header">
                <span class="meta-card__icon">${escapeHTML(goal.icon || '🎯')}</span>
                <div class="meta-card__heading">
                    <h3 class="meta-card__title">${escapeHTML(goal.name)}</h3>
                    <span class="meta-card__deadline">${goal.deadline ? `Límite: ${formatDate(goal.deadline)}` : 'Sin fecha'}</span>
                </div>
                ${isCompleted ? '<span class="meta-card__badge">✓ Completada</span>' : ''}
            </header>
            <p class="meta-card__amount">
                <strong class="mono">${currency(goal.saved)}</strong>
                <span>de ${currency(goal.target)}</span>
            </p>
            <div class="progress-track">
                <div class="progress-fill" style="width:${percentageWidth}%; background:${isCompleted ? 'var(--success-color)' : 'var(--info-color)'}"></div>
            </div>
            <div class="meta-card__progress">
                <span class="meta-card__percent" style="color:${isCompleted ? 'var(--success-color)' : 'inherit'}">${percentageText}%</span>
                ${!isCompleted ? `<span class="meta-card__remaining">Faltan ${currency(remaining)}</span>` : '<span class="meta-card__remaining">¡Meta alcanzada!</span>'}
            </div>
            <footer class="meta-card__actions">
                <button type="button" class="btn-primary" data-goal-action="contribute" data-id="${escapeAttr(goal.id)}">Abonar</button>
                <button type="button" class="btn-secondary" data-goal-action="edit" data-id="${escapeAttr(goal.id)}">Editar</button>
            </footer>
        </article>
        `;
    });

    // Inserción única en el DOM
    container.innerHTML = html;
}

/* ---------- MODAL: crear / editar meta (con selector de iconos) ---------- */
// Devuelve { form, deleteBtn }
export function openGoalModal(goal = null) {
    closeModals();

    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.id = 'goalModal';

    const icons = ['🎯', '🏖️', '🚗', '🏠', '📱', '✈️', '🎓', '💻', '💍', '💰'];
    const currentIcon = goal?.icon || icons[0];
    const allMore = Object.values(EMOJI_GROUPS).flat();
    // Si la meta tiene un ícono que no está en la fila rápida, se muestra al inicio
    if (!icons.includes(currentIcon)) icons.unshift(currentIcon);

    modal.innerHTML = `
      <div class="modal modal--meta" role="dialog" aria-modal="true">
        <div class="modal__header">
          <h2 class="modal__title">${goal ? 'Editar meta' : 'Crear nueva meta'}</h2>
          <button type="button" class="modal__close" id="closeGoalBtn" aria-label="Cerrar">×</button>
        </div>
        <div class="modal__body">
          <form id="goalForm">
            <div class="input-group">
              <label>ÍCONO</label>
              <div class="icon-picker" id="iconQuickRow">
                ${icons.map(i => iconButton(i, currentIcon)).join('')}
              </div>
              <details class="emoji-more">
                <summary>Ver más emojis (${allMore.length})</summary>
                ${Object.entries(EMOJI_GROUPS).map(([group, list]) => `
                  <p class="emoji-group__title">${escapeHTML(group)}</p>
                  <div class="icon-picker">${list.map(i => iconButton(i, currentIcon)).join('')}</div>`).join('')}
                <label class="emoji-custom">
                  <span>¿No está el que buscas? Escríbelo o pégalo (en Windows: tecla Windows + .)</span>
                  <input type="text" id="customEmoji" maxlength="16" autocomplete="off" placeholder="😀">
                </label>
                <small class="emoji-custom__error" id="customEmojiError" hidden>Solo se permite un emoji.</small>
              </details>
              <input type="hidden" name="icon" id="inputGoalIcon" value="${escapeAttr(currentIcon)}">
            </div>

            <div class="input-group">
              <label>NOMBRE DE LA META</label>
              <input type="text" name="name" required maxlength="70" value="${escapeAttr(goal?.name || '')}" placeholder="Ej. Celular Nuevo">
            </div>

            <div class="modal__row">
              <div class="input-group">
                <label>MONTO OBJETIVO</label>
                <input type="text" name="target" required data-money placeholder="0" value="${escapeAttr(goal?.target || '')}">
              </div>
              <div class="input-group">
                <label>AHORRO ACTUAL</label>
                <input type="text" name="saved" data-money placeholder="0" value="${escapeAttr(goal?.saved || '')}" ${goal ? 'readonly style="background:var(--bg-muted)"' : ''}>
              </div>
            </div>

            <div class="input-group">
              <label>FECHA LÍMITE</label>
              <input type="date" name="deadline" value="${escapeAttr(goal?.deadline || '')}" ${goal ? '' : `min="${new Date().toLocaleDateString('en-CA')}"`}>
            </div>

            <div class="modal__actions">
              <button type="button" class="btn-secondary" id="cancelGoalBtn">Cancelar</button>
              <button type="submit" class="btn-primary modal__submit">${goal ? 'Guardar' : 'Crear meta'}</button>
            </div>

            ${goal ? '<button type="button" class="btn-danger-outline" id="deleteGoalBtn">Eliminar meta</button>' : ''}
          </form>
        </div>
      </div>
    `;

    document.body.appendChild(modal);

    // Lógica del selector de iconos (fila rápida, lista ampliada y emoji personalizado)
    const iconInput = modal.querySelector('#inputGoalIcon');
    const quickRow = modal.querySelector('#iconQuickRow');
    const QUICK_MAX = 10;
    const selectIcon = (icon, fromMore = false) => {
        iconInput.value = icon;
        // El emoji elegido pasa al inicio de la fila de arriba (se ve primero y marcado)
        const existing = quickRow.querySelector(`[data-icon="${CSS.escape(icon)}"]`);
        if (existing) quickRow.prepend(existing);
        else quickRow.insertAdjacentHTML('afterbegin', iconButton(icon, icon));
        while (quickRow.children.length > QUICK_MAX) quickRow.lastElementChild.remove();
        modal.querySelectorAll('.icon-option').forEach(b => b.classList.toggle('is-selected', b.dataset.icon === icon));
        if (fromMore) {
            const more = modal.querySelector('.emoji-more');
            if (more) more.open = false;
            quickRow.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
    };
    modal.addEventListener('click', e => {
        const btn = e.target.closest('.icon-option');
        if (btn) selectIcon(btn.dataset.icon, !quickRow.contains(btn));
    });
    const custom = modal.querySelector('#customEmoji');
    const customError = modal.querySelector('#customEmojiError');
    custom?.addEventListener('input', () => {
        const emoji = firstEmoji(custom.value);
        customError.hidden = !custom.value || Boolean(emoji);
        if (emoji) {
            custom.value = '';
            selectIcon(emoji, true);
        }
    });

    modal.querySelector('#closeGoalBtn').addEventListener('click', closeModals);
    modal.querySelector('#cancelGoalBtn').addEventListener('click', closeModals);
    modal.addEventListener('click', e => { if (e.target === modal) closeModals(); });

    initMoneyInputs(modal);
    return {
        form: modal.querySelector('#goalForm'),
        deleteBtn: modal.querySelector('#deleteGoalBtn')
    };
}

/* ---------- MODAL: abonar / retirar (independiente) ---------- */
export function openContributeModal(goal) {
    closeModals();

    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.id = 'contributeModal';

    modal.innerHTML = `
      <div class="modal" data-type="ingreso" role="dialog" aria-modal="true">
        <div class="modal__header">
          <h2 class="modal__title">Abonar a ${escapeHTML(goal.name)}</h2>
          <button type="button" class="modal__close" id="closeContributeBtn" aria-label="Cerrar">×</button>
        </div>
        <div class="modal__body">
          <form id="contributeForm">
            <div class="modal__tabs">
              <button type="button" class="modal__tab active" data-type="abonar" aria-selected="true">↑ Abonar</button>
              <button type="button" class="modal__tab" data-type="retirar" aria-selected="false">↓ Retirar</button>
            </div>
            <input type="hidden" name="type" id="contributeType" value="abonar">

            <div class="input-group">
              <label>MONTO</label>
              <div class="modal__amount">
                <span>$</span>
                <input type="text" name="amount" required data-money placeholder="0">
              </div>
            </div>

            <div class="input-group">
              <label>COMENTARIO (Opcional)</label>
              <input type="text" name="comment" maxlength="50" placeholder="Ej. Ahorro quincena">
            </div>

            <div class="modal__actions">
              <button type="button" class="btn-secondary" id="cancelContributeBtn">Cancelar</button>
              <button type="submit" class="btn-primary modal__submit" id="submitContributeBtn">Abonar a meta</button>
            </div>
          </form>
        </div>
      </div>
    `;

    document.body.appendChild(modal);

    const tabs = modal.querySelectorAll('.modal__tab');
    const inputType = modal.querySelector('#contributeType');
    const modalDiv = modal.querySelector('.modal');
    const submitBtn = modal.querySelector('#submitContributeBtn');

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            tabs.forEach(t => { t.classList.remove('active'); t.setAttribute('aria-selected', 'false'); });
            tab.classList.add('active');
            tab.setAttribute('aria-selected', 'true');
            inputType.value = tab.dataset.type;

            if (tab.dataset.type === 'abonar') {
                modalDiv.dataset.type = 'ingreso'; // verde
                submitBtn.textContent = 'Abonar a meta';
            } else {
                modalDiv.dataset.type = 'gasto';   // rojo
                submitBtn.textContent = 'Retirar de meta';
            }
        });
    });

    modal.querySelector('#closeContributeBtn').addEventListener('click', closeModals);
    modal.querySelector('#cancelContributeBtn').addEventListener('click', closeModals);
    modal.addEventListener('click', e => { if (e.target === modal) closeModals(); });

    initMoneyInputs(modal);
    return modal.querySelector('#contributeForm');
}

export function closeModals() {
    document.getElementById('goalModal')?.remove();
    document.getElementById('contributeModal')?.remove();
}

export function getFormData(form) {
    return normalizeMoneyFields(form, Object.fromEntries(new FormData(form).entries()));
}

function currency(value) {
    return formatMoney(value);
}

function formatDate(value) {
    return fmtDate(value);
}

function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
}

function escapeHTML(value) {
    return String(value ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#039;');
}

function escapeAttr(value) { return escapeHTML(value); }

/* ---------- Emojis para las metas ---------- */
const EMOJI_GROUPS = {
    'Viajes': ['✈️', '🏖️', '🏝️', '🗺️', '🧳', '🏔️', '🚢', '🎢', '🗽', '🏕️'],
    'Hogar': ['🏠', '🏡', '🛋️', '🛏️', '🔑', '🧺', '🪴', '🏗️'],
    'Vehículos': ['🚗', '🏍️', '🚲', '🛵', '🚙', '⛽'],
    'Tecnología': ['📱', '💻', '🎧', '📷', '🎮', '⌚', '🖥️', '📺'],
    'Estudio y trabajo': ['🎓', '📚', '✏️', '💼', '🧑‍💻', '🔬'],
    'Salud y deporte': ['🏋️', '⚽', '🚴', '🧘', '🩺', '🦷', '💊'],
    'Familia y fiestas': ['💍', '👶', '🎂', '🎁', '🎄', '💐', '🐶', '🐱'],
    'Dinero': ['💰', '💵', '🏦', '📈', '🪙', '💳', '🐷', '🛡️'],
    'Otros': ['🎯', '⭐', '❤️', '🎸', '🎨', '🍽️', '👗', '👟'],
};

function iconButton(icon, selected) {
    return `<button type="button" class="icon-option ${icon === selected ? 'is-selected' : ''}" data-icon="${escapeAttr(icon)}" aria-label="Ícono ${escapeAttr(icon)}">${escapeHTML(icon)}</button>`;
}

/** Devuelve el primer emoji del texto (o '' si lo escrito no es un emoji). */
function firstEmoji(text) {
    const value = String(text || '').trim();
    if (!value) return '';
    const segment = typeof Intl.Segmenter === 'function'
        ? new Intl.Segmenter('es', { granularity: 'grapheme' }).segment(value)[Symbol.iterator]().next().value?.segment
        : [...value][0];
    return segment && /\p{Extended_Pictographic}/u.test(segment) && !/[\p{L}\p{N}]/u.test(segment) ? segment : '';
}

