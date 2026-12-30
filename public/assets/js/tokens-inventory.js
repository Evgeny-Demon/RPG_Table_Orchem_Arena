(function () {
    const CELL = 50;
    const TOKEN = 40;
    const OFF = (CELL - TOKEN) / 2;

    let map = null;
    let grid = null;
    let battleCells = null;
    let cols = 10;
    let rows = 10;
    let selected = null;
    let MAP_FILE = '';
    let lastTokenEvent = {};

    function syncLibSelection() {
        if (typeof window.__syncTokenLibSelection === 'function') {
            window.__syncTokenLibSelection();
        }
    }

    function clearSelectedToken() {
        if (!selected) return;
        selected.style.outline = '';
        selected.classList.remove('placed-token--selected');
        selected = null;
        syncLibSelection();
    }

    function attachTokenHandlers(token) {
        if (token.dataset.tokenSrc) {
            window.__tokenSrcCache = window.__tokenSrcCache || {};
            window.__tokenSrcCache[token.dataset.tokenId] = token.dataset.tokenSrc;
        }
        token.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('text/plain', JSON.stringify({
                type: 'move',
                id: token.dataset.tokenId,
                src: token.dataset.tokenSrc,
                size: token.dataset.size || 'small'
            }));
            e.dataTransfer.effectAllowed = 'move';
            setTimeout(() => { token.style.opacity = '0.4'; }, 0);
        });
        token.addEventListener('dragend', () => { token.style.opacity = '1'; });
        token.addEventListener('click', (e) => {
            e.stopPropagation();
            if (selected && selected !== token) {
                selected.style.outline = '';
                selected.classList.remove('placed-token--selected');
            }
            selected = token;
            selected.style.outline = '3px solid #ffd700';
            selected.classList.add('placed-token--selected');
            syncLibSelection();
        });
        token.addEventListener('contextmenu', (e) => {
            e.preventDefault();
            e.stopPropagation();

            fetch(window.location.pathname, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action_id: 'del-token-from-map',
                    token_id: token.dataset.tokenId,
                    map_file: MAP_FILE,
                    event_type: 'move',
                    token_cordinats_y: -1,
                    token_cordinats_x: -1
                })
            });
        });
    }

    function placeToken(td, row, col) {
        if (window.__USER_ROLE === 2 && (td.visibility === false || td.visibility === '0' || td.visibility === 0 || td.visibility === 'false')) return;

        const sz = td.size || 'small';
        const span = sz === 'big' ? 2 : 1;
        const sizePx = span * CELL - OFF * 2;

        const token = document.createElement('div');
        token.className = 'placed-token';
        token.draggable = true;
        token.dataset.tokenId = td.id;
        token.dataset.tokenSrc = td.src || '';
        token.dataset.row = row;
        token.dataset.col = col;
        token.dataset.size = sz;
        token.style.cssText = `
            position: absolute;
            z-index: 2;
            width: ${sizePx}px;
            height: ${sizePx}px;
            border-radius: 50%;
            top: ${(row * CELL + OFF)}px;
            left: ${(col * CELL + OFF)}px;
            cursor: grab;
            user-select: none;
            background-color: transparent;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            transition: top 0.25s ease, left 0.25s ease;
            ${td.src ? `background-image: url("${td.src}");` : 'background-color: #ff4444;'}
        `;
        attachTokenHandlers(token);
        map.appendChild(token);
        return token;
    }

    function getTokenSrc(data) {
        if (data.token_src) return data.token_src;
        if (window.__tokenSrcCache && window.__tokenSrcCache[data.token_id]) {
            return window.__tokenSrcCache[data.token_id];
        }
        const cell = document.querySelector(`.token-inventory-cell[data-token-id="${data.token_id}"]`);
        return cell ? cell.dataset.tokenSrc : '';
    }

    function applyTokenEvent(data) {
        if (data.token_id === undefined || data.token_id === null) return;
        if (!map || !map.isConnected) return;
        lastTokenEvent[data.token_id] = data;

        const x = +data.token_cordinats_x;
        const y = +data.token_cordinats_y;

        if (data.event_type === 'remove' || (x === -1 && y === -1)) {
            const existing = map.querySelector(`.placed-token[data-token-id="${data.token_id}"]`);
            if (existing) {
                if (selected === existing) {
                    selected = null;
                    syncLibSelection();
                }
                existing.remove();
            }
            return;
        }

        if (window.__USER_ROLE === 2 && (data.visibility === false || data.visibility === '0' || data.visibility === 0 || data.visibility === 'false')) {
            const existingHidden = map.querySelector(`.placed-token[data-token-id="${data.token_id}"]`);
            if (existingHidden) {
                if (selected === existingHidden) {
                    selected = null;
                    syncLibSelection();
                }
                existingHidden.remove();
            }
            return;
        }

        let token = map.querySelector(`.placed-token[data-token-id="${data.token_id}"]`);
        if (!token) {
            const src = getTokenSrc(data);
            if (src) {
                placeToken({ id: data.token_id, src: src, visibility: data.visibility, size: data.size }, y, x);
                return;
            }
            const eventId = data.token_id;
            fetch(window.location.pathname, { credentials: 'same-origin' })
                .then(function (r) { return r.text(); })
                .then(function (html) {
                    if (lastTokenEvent[eventId] !== data) return;
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var el = doc.querySelector('.placed-token[data-token-id="' + eventId + '"]');
                    var fetchedSrc = el ? (el.dataset.tokenSrc || '') : '';
                    if (!fetchedSrc) return;
                    window.__tokenSrcCache = window.__tokenSrcCache || {};
                    window.__tokenSrcCache[eventId] = fetchedSrc;
                    if (map.querySelector('.placed-token[data-token-id="' + eventId + '"]')) return;
                    placeToken({ id: eventId, src: fetchedSrc, visibility: data.visibility, size: data.size }, y, x);
                })
                .catch(function (err) { console.error('[fetch token src]', err); });
            return;
        }

        const newSize = data.size || token.dataset.size || 'small';
        const coordsChanged = (+token.dataset.row !== y) || (+token.dataset.col !== x);
        const sizeChanged = token.dataset.size !== newSize;
        if (!coordsChanged && !sizeChanged) return;

        token.dataset.row = y;
        token.dataset.col = x;
        token.dataset.size = newSize;

        const span = newSize === 'big' ? 2 : 1;
        const sizePx = span * CELL - OFF * 2;
        token.style.width  = sizePx + 'px';
        token.style.height = sizePx + 'px';
        token.style.top    = (y * CELL + OFF) + 'px';
        token.style.left   = (x * CELL + OFF) + 'px';
    }

    function emitTokenEvent(data) {
        applyTokenEvent(data);
        fetch(window.location.pathname, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(data)
        });
    }

    function initMapScripts() {
        map = document.querySelector('.map');
        if (!map) return;
        grid = document.querySelector('.grid');
        battleCells = document.querySelectorAll('.map .cell');
        selected = null;
        MAP_FILE = document.getElementById('map_file')?.value || '';

        cols = grid ? Math.floor(window.getComputedStyle(grid).gridTemplateColumns.split(' ').length) : 10;
        rows = Math.ceil(battleCells.length / cols);

        battleCells.forEach((cell, i) => {
            cell.dataset.row = Math.floor(i / cols);
            cell.dataset.col = i % cols;
            cell.addEventListener('dragover', (e) => {
                e.preventDefault();
                cell.style.background = 'rgba(255,215,0,0.4)';
            });
            cell.addEventListener('dragleave', () => { cell.style.background = ''; });
            cell.addEventListener('drop', (e) => {
                e.preventDefault();
                cell.style.background = '';
                const raw = e.dataTransfer.getData('text/plain');
                if (!raw) return;
                const td = JSON.parse(raw);

                if (window.__USER_ROLE === 2 && td.visibility === false) {
                    return;
                }

                const payload = {
                    action_id: 'save-token-state',
                    map_file: MAP_FILE,
                    event_type: td.type === 'spawn' ? 'spawn' : 'move',
                    token_id: td.id,
                    token_cordinats_x: +cell.dataset.col,
                    token_cordinats_y: +cell.dataset.row,
                    size: td.size || 'small'
                };
                if (td.type === 'spawn') {
                    payload.visibility = td.visibility ? '1' : '0';
                }

                emitTokenEvent(payload);
            });
        });

        document.querySelectorAll('.placed-token').forEach(attachTokenHandlers);

        map.addEventListener('click', (e) => {
            if (!e.target.closest('.placed-token')) clearSelectedToken();
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initMapScripts();

        new MutationObserver(() => {
            const live = document.querySelector('.map');
            if (!live) return;
            const mapChanged = map !== live || !map.isConnected;
            const cellsChanged = battleCells && battleCells[0] && !battleCells[0].isConnected;
            if (mapChanged || cellsChanged) initMapScripts();
        }).observe(document.body, { childList: true, subtree: true });

        document.addEventListener('keydown', (e) => {
            if (!selected) return;
            const d = { ArrowUp: [-1, 0], ArrowDown: [1, 0], ArrowLeft: [0, -1], ArrowRight: [0, 1] }[e.key];
            if (!d) return;
            e.preventDefault();
            const span = selected.dataset.size === 'big' ? 2 : 1;
            const r = +selected.dataset.row + d[0];
            const c = +selected.dataset.col + d[1];
            if (r < 0 || c < 0 || r + span > rows || c + span > cols) return;
            emitTokenEvent({
                action_id: 'save-token-state',
                map_file: MAP_FILE,
                event_type: 'move',
                token_id: selected.dataset.tokenId,
                token_cordinats_x: c,
                token_cordinats_y: r,
                size: selected.dataset.size || 'small'
            });
        });

        window.bindInventoryCells = () => {
            document.querySelectorAll('.token-inventory-cell:not([data-bound])').forEach((cell) => {
                cell.dataset.bound = '1';
                cell.addEventListener('dragstart', (e) => {
                    if (e.target.closest('.token-inventory-cell__edit-btn, .token-inventory-cell__toggle')) {
                        e.preventDefault();
                        return;
                    }
                    e.dataTransfer.setData('text/plain', JSON.stringify({
                        type: 'spawn',
                        id: cell.dataset.tokenId,
                        src: cell.dataset.tokenSrc,
                        size: cell.dataset.tokenSize || 'small',
                        visibility: cell.dataset.tokenVisibility === '1'
                    }));
                    e.dataTransfer.effectAllowed = 'copy';
                });
            });
        };

        if (document.querySelector('.token-inventory-cell')) window.bindInventoryCells();

        new MutationObserver(() => {
            if (document.querySelector('.token-inventory-cell:not([data-bound])')) window.bindInventoryCells();
        }).observe(document.body, { childList: true, subtree: true });
    });

    const tokenCentrifuge = new Centrifuge('ws://localhost:8000/connection/websocket');
    tokenCentrifuge.connect();
    const syncChannel = tokenCentrifuge.newSubscription(String(activeCompanyId));
    syncChannel.on('publication', (ctx) => applyTokenEvent(ctx.data));
    syncChannel.subscribe();
})();

(function () {
    'use strict';
    if (window.__tokenLibSelectionSync) return;
    window.__tokenLibSelectionSync = true;

    var syncing = false;

    function syncSelected() {
        if (syncing) return;
        syncing = true;
        var selectedEl = document.querySelector('.placed-token--selected');
        var id = selectedEl ? selectedEl.dataset.tokenId : null;

        document.querySelectorAll('.token-inventory-cell').forEach(function (cell) {
            var on = !!id && cell.dataset.tokenId === id;
            if (cell.classList.contains('token-inventory-cell--selected') !== on) {
                cell.classList.toggle('token-inventory-cell--selected', on);
            }
        });
        syncing = false;
    }

    window.__syncTokenLibSelection = syncSelected;

    var mapEl = document.querySelector('.map');
    if (mapEl) {
        new MutationObserver(function () { setTimeout(syncSelected, 0); })
            .observe(mapEl, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'] });
    }

    var slot = document.getElementById('tokens-slot');
    if (slot) {
        new MutationObserver(function () { setTimeout(syncSelected, 0); })
            .observe(slot, { childList: true, subtree: true });
    }

    new MutationObserver(function () { setTimeout(syncSelected, 0); })
        .observe(document.body, { childList: true, subtree: true });

    document.addEventListener('click', function () { setTimeout(syncSelected, 0); }, true);

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', syncSelected);
    else syncSelected();
})();

(function () {
    'use strict';
    if (window.__tokenNotepadModalBound) return;
    window.__tokenNotepadModalBound = true;

    var modal = null;
    var backdrop = null;
    var currentCell = null;
    var drag = null;

    function createModal() {
        if (modal) return;

        backdrop = document.createElement('div');
        backdrop.className = 'token-notepad-backdrop';

        modal = document.createElement('div');
        modal.className = 'token-notepad';
        modal.innerHTML =
            '<div class="token-notepad__head">' +
                '<img class="token-notepad__avatar" src="" alt="">' +
                '<div class="token-notepad__title"></div>' +
                '<button type="button" class="token-notepad__close" title="Закрыть">✕</button>' +
            '</div>' +
            '<div class="token-notepad__body">' +
                '<textarea class="token-notepad__textarea" placeholder="Комментарий мастера..."></textarea>' +
                '<div class="token-notepad__actions">' +
                    '<button type="button" class="token-notepad__save">OK</button>' +
                    '<button type="button" class="token-notepad__cancel">✕</button>' +
                '</div>' +
            '</div>';

        document.body.appendChild(backdrop);
        document.body.appendChild(modal);

        backdrop.addEventListener('mousedown', function (e) {
            if (e.target === backdrop) closeModal();
        });

        modal.querySelector('.token-notepad__close').addEventListener('click', closeModal);
        modal.querySelector('.token-notepad__cancel').addEventListener('click', closeModal);
        modal.querySelector('.token-notepad__save').addEventListener('click', saveComment);

        modal.querySelector('.token-notepad__textarea').addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && e.ctrlKey) {
                e.preventDefault();
                saveComment();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closeModal();
            }
        });

        modal.querySelector('.token-notepad__head').addEventListener('mousedown', function (e) {
            if (e.target.closest('.token-notepad__close')) return;
            e.preventDefault();
            var rect = modal.getBoundingClientRect();
            drag = { dx: e.clientX - rect.left, dy: e.clientY - rect.top };
            modal.style.transform = 'none';
            modal.style.left = rect.left + 'px';
            modal.style.top = rect.top + 'px';
            modal.style.margin = '0';
        });

        document.addEventListener('mousemove', function (e) {
            if (!drag || !modal) return;
            var maxLeft = Math.max(0, window.innerWidth - modal.offsetWidth);
            var maxTop = Math.max(0, window.innerHeight - modal.offsetHeight);
            var left = Math.min(Math.max(0, e.clientX - drag.dx), maxLeft);
            var top = Math.min(Math.max(0, e.clientY - drag.dy), maxTop);
            modal.style.left = left + 'px';
            modal.style.top = top + 'px';
        }, true);

        document.addEventListener('mouseup', function () { drag = null; }, true);
    }

    function openModal(cell) {
        createModal();
        currentCell = cell;

        var tokenId = cell.dataset.tokenId || '';
        var name = cell.dataset.tokenName || '';
        var comment = cell.dataset.tokenComment;
        if (comment === undefined || comment === null) {
            var c = cell.querySelector('.token-inventory-cell__comment');
            comment = c ? c.textContent.trim() : '';
            if (comment === '—') comment = '';
        }

        var img = cell.querySelector('.token-inventory-cell__img');
        var avatar = modal.querySelector('.token-notepad__avatar');
        if (img && img.src) {
            avatar.src = img.src;
            avatar.style.display = '';
        } else {
            avatar.removeAttribute('src');
            avatar.style.display = 'none';
        }

        modal.querySelector('.token-notepad__title').textContent = name || ('Токен #' + tokenId);
        var ta = modal.querySelector('.token-notepad__textarea');
        ta.value = comment || '';
        ta.dataset.tokenId = tokenId;

        modal.style.left = '';
        modal.style.top = '';
        modal.style.transform = '';
        modal.style.margin = '';

        backdrop.style.display = '';
        modal.style.display = '';

        setTimeout(function () {
            ta.focus();
            ta.setSelectionRange(ta.value.length, ta.value.length);
        }, 0);
    }

    function closeModal() {
        if (!modal) return;
        backdrop.style.display = 'none';
        modal.style.display = 'none';
        currentCell = null;
    }

    function saveComment() {
        if (!modal || !currentCell) return;

        var ta = modal.querySelector('.token-notepad__textarea');
        var saveBtn = modal.querySelector('.token-notepad__save');
        var cancelBtn = modal.querySelector('.token-notepad__cancel');
        var text = ta.value;
        var cell = currentCell;

        var origSave = saveBtn.textContent;
        saveBtn.disabled = true;
        cancelBtn.disabled = true;
        saveBtn.textContent = '...';

        var fd = new FormData();
        fd.append('action_id', 'edit-comment-token');
        fd.append('token_id', cell.dataset.tokenId || '');
        fd.append('text', text);

        fetch(window.location.pathname, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.text();
        })
        .then(function () {
            cell.dataset.tokenComment = text;
            var c = cell.querySelector('.token-inventory-cell__comment');
            if (c) c.textContent = text.trim() !== '' ? text : '—';

            saveBtn.disabled = false;
            cancelBtn.disabled = false;
            saveBtn.textContent = origSave;
            closeModal();
        })
        .catch(function (err) {
            console.error('[save-comment]', err);
            saveBtn.disabled = false;
            cancelBtn.disabled = false;
            saveBtn.textContent = 'Ошибка';
            setTimeout(function () { saveBtn.textContent = origSave; }, 1500);
        });
    }

    document.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('.token-inventory-cell__edit-btn') : null;
        if (!btn) return;

        e.preventDefault();
        e.stopPropagation();
        var cell = btn.closest('.token-inventory-cell');
        if (cell) openModal(cell);
    }, true);
})();

(function () {
    'use strict';
    if (window.__tokenVisibilityToggleBound) return;
    window.__tokenVisibilityToggleBound = true;

    document.addEventListener('mousedown', function (e) {
        if (e.target && e.target.closest && e.target.closest('.token-inventory-cell__toggle')) {
            e.stopPropagation();
        }
    }, true);

    document.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('.token-inventory-cell__toggle') : null;
        if (!btn) return;

        e.preventDefault();
        e.stopPropagation();

        var cell = btn.closest('.token-inventory-cell');
        if (!cell) return;

        var isOn = btn.classList.toggle('is-on');
        btn.classList.toggle('is-off', !isOn);
        btn.title = isOn ? 'Включено' : 'Выключено';

        fetch(window.location.pathname, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action_id: 'switch-visibility-token',
                token_id: cell.dataset.tokenId,
                token_src: cell.dataset.tokenSrc || ''
            })
        });
    }, true);
})();