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
            if (selected) selected.style.outline = '';
            selected = token;
            selected.style.outline = '3px solid #ffd700';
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
            map.querySelector(`.placed-token[data-token-id="${data.token_id}"]`)?.remove();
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
            if (!e.target.closest('.placed-token') && selected) {
                selected.style.outline = '';
                selected = null;
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initMapScripts();

        // авто-переинициализация при смене карты (новый .map или новые .cell)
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