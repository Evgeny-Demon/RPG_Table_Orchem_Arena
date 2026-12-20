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
        token.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('text/plain', JSON.stringify({
                type: 'move',
                id: token.dataset.tokenId,
                src: token.dataset.tokenSrc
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
    }

    function placeToken(td, row, col) {
        const token = document.createElement('div');
        token.className = 'placed-token';
        token.draggable = true;
        token.dataset.tokenId = td.id;
        token.dataset.tokenSrc = td.src || '';
        token.dataset.row = row;
        token.dataset.col = col;
        token.style.cssText = `
            position: absolute;
            z-index: 2;
            width: ${TOKEN}px;
            height: ${TOKEN}px;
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
        const cell = document.querySelector(`.token-inventory-cell[data-token-id="${data.token_id}"]`);
        return cell ? cell.dataset.tokenSrc : '';
    }

    function applyTokenEvent(data) {
        if (data.token_id === undefined || data.token_id === null) return;
        if (!map || !map.isConnected) return;

        const x = +data.token_cordinats_x;
        const y = +data.token_cordinats_y;

        if (data.event_type === 'remove') {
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

        let token = map.querySelector(`.placed-token[data-token-id="${data.token_id}"]`);
        if (!token) {
            placeToken({ id: data.token_id, src: getTokenSrc(data) }, y, x);
            return;
        }
        token.dataset.row = y;
        token.dataset.col = x;
        token.style.top = (y * CELL + OFF) + 'px';
        token.style.left = (x * CELL + OFF) + 'px';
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
                const row = +cell.dataset.row;
                const col = +cell.dataset.col;
                emitTokenEvent({
                    action_id: 'save-token-state',
                    map_file: MAP_FILE,
                    event_type: td.type === 'spawn' ? 'spawn' : 'move',
                    token_id: td.id,
                    token_cordinats_x: col,
                    token_cordinats_y: row
                });
            });
        });

        document.querySelectorAll('.placed-token').forEach(attachTokenHandlers);

        map.addEventListener('click', (e) => {
            if (!e.target.closest('.placed-token')) {
                clearSelectedToken();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initMapScripts();

        const obs = new MutationObserver(() => {
            const live = document.querySelector('.map');
            if (!live) return;
            const mapChanged = map !== live || !map.isConnected;
            const cellsChanged = battleCells && battleCells[0] && !battleCells[0].isConnected;
            if (mapChanged || cellsChanged) {
                initMapScripts();
            }
        });
        obs.observe(document.body, { childList: true, subtree: true });

        document.addEventListener('keydown', (e) => {
            if (!selected) return;
            const d = { ArrowUp: [-1, 0], ArrowDown: [1, 0], ArrowLeft: [0, -1], ArrowRight: [0, 1] }[e.key];
            if (!d) return;
            e.preventDefault();
            const r = +selected.dataset.row + d[0];
            const c = +selected.dataset.col + d[1];
            if (r < 0 || c < 0 || r >= rows || c >= cols) return;
            emitTokenEvent({
                action_id: 'save-token-state',
                map_file: MAP_FILE,
                event_type: 'move',
                token_id: selected.dataset.tokenId,
                token_cordinats_x: c,
                token_cordinats_y: r
            });
        });

        window.bindInventoryCells = () => {
            document.querySelectorAll('.token-inventory-cell:not([data-bound])').forEach((cell) => {
                cell.dataset.bound = '1';
                cell.addEventListener('dragstart', (e) => {
                    e.dataTransfer.setData('text/plain', JSON.stringify({
                        type: 'spawn',
                        id: cell.dataset.tokenId,
                        src: cell.dataset.tokenSrc
                    }));
                    e.dataTransfer.effectAllowed = 'copy';
                });
            });
        };
        if (document.querySelector('.token-inventory-cell')) {
            window.bindInventoryCells();
        }
    });

    const tokenCentrifuge = new Centrifuge('ws://localhost:8000/connection/websocket');
    tokenCentrifuge.connect();
    const TOKENS_CHANNEL = String(activeCompanyId);
    const syncChannel = tokenCentrifuge.newSubscription(TOKENS_CHANNEL);
    syncChannel.on('publication', (ctx) => {
        applyTokenEvent(ctx.data);
    });
    syncChannel.subscribe();
})();


(function () {
    'use strict';

    if (window.__tokenCommentEditBound) return;
    window.__tokenCommentEditBound = true;

    document.addEventListener('mousedown', function (e) {
        if (e.target && e.target.closest && e.target.closest('.token-inventory-cell__edit-btn, .token-inventory-cell__form')) {
            e.stopPropagation();
        }
    }, true);

    document.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('.token-inventory-cell__edit-btn') : null;
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();

        var cell = btn.closest('.token-inventory-cell');
        if (!cell) return;

        cell.classList.add('is-editing');
        cell.setAttribute('draggable', 'false');

        var ta = cell.querySelector('.token-inventory-cell__textarea');
        if (ta) {
            ta.focus();
            ta.setSelectionRange(ta.value.length, ta.value.length);
        }
    }, true);

    document.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('.token-inventory-cell__cancel') : null;
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();

        var cell = btn.closest('.token-inventory-cell');
        if (!cell) return;

        cell.classList.remove('is-editing');
        cell.setAttribute('draggable', 'true');

        var ta = cell.querySelector('.token-inventory-cell__textarea');
        if (ta) ta.value = cell.dataset.tokenComment || '';
    }, true);

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.classList || !form.classList.contains('token-inventory-cell__form')) return;

        e.preventDefault();
        e.stopPropagation();

        var cell = form.closest('.token-inventory-cell');
        if (!cell) return;

        var ta = form.querySelector('textarea[name="text"]');
        var saveBtn = form.querySelector('.token-inventory-cell__save');
        var cancelBtn = form.querySelector('.token-inventory-cell__cancel');
        if (!ta) return;

        var text = ta.value;
        var origSave = saveBtn ? saveBtn.textContent : 'OK';
        if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = '...'; }
        if (cancelBtn) cancelBtn.disabled = true;

        var fd = new FormData(form);
        var url = form.getAttribute('action') || window.location.href;

        fetch(url, {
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
            var commentEl = cell.querySelector('.token-inventory-cell__comment');
            if (commentEl) commentEl.textContent = text.trim() !== '' ? text : '—';

            cell.classList.remove('is-editing');
            cell.setAttribute('draggable', 'true');

            if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = origSave; }
            if (cancelBtn) cancelBtn.disabled = false;
        })
        .catch(function (err) {
            console.error('[save-comment]', err);
            if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = 'Ошибка'; }
            if (cancelBtn) cancelBtn.disabled = false;
            setTimeout(function () {
                if (saveBtn) saveBtn.textContent = origSave;
            }, 1500);
        });
    }, true);

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' || !e.ctrlKey) return;
        var ta = e.target;
        if (!ta || !ta.classList || !ta.classList.contains('token-inventory-cell__textarea')) return;
        e.preventDefault();
        var form = ta.closest('form');
        if (!form) return;
        if (form.requestSubmit) form.requestSubmit();
        else form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    }, true);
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
        new MutationObserver(function () {
            setTimeout(syncSelected, 0);
        }).observe(mapEl, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'] });
    }

    var slot = document.getElementById('tokens-slot');
    if (slot) {
        new MutationObserver(function () {
            setTimeout(syncSelected, 0);
        }).observe(slot, { childList: true, subtree: true });
    }

    new MutationObserver(function () {
        setTimeout(syncSelected, 0);
    }).observe(document.body, { childList: true, subtree: true });

    document.addEventListener('click', function () {
        setTimeout(syncSelected, 0);
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', syncSelected);
    } else {
        syncSelected();
    }
})();