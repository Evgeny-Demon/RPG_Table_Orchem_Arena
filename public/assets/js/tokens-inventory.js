document.addEventListener('DOMContentLoaded', () => {
    const map = document.querySelector('.map');
    const grid = document.querySelector('.grid');
    const battleCells = document.querySelectorAll('.map .cell');

    const cols = grid ? Math.floor(window.getComputedStyle(grid).gridTemplateColumns.split(' ').length) : 10;
    const rows = Math.ceil(battleCells.length / cols);
    battleCells.forEach((cell, i) => {
        cell.dataset.row = Math.floor(i / cols);
        cell.dataset.col = i % cols;
    });

    const CELL = 50;
    const TOKEN = 40;
    const OFF = (CELL - TOKEN) / 2;

    let selected = null;

    function placeToken(td, row, col) {
        const token = document.createElement('div');
        token.className = 'placed-token';
        token.draggable = true;
        token.dataset.tokenId = td.id;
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

        token.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('text/plain', JSON.stringify({
                type: 'move',
                id: td.id,
                src: td.src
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

        map.appendChild(token);
        return token;
    }

    battleCells.forEach(cell => {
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
            const row = +cell.dataset.row, col = +cell.dataset.col;

            if (td.type === 'spawn') {
                placeToken(td, row, col);
            } else if (td.type === 'move') {
                const existing = map.querySelector(`.placed-token[data-token-id="${td.id}"]`);
                if (existing) {
                    existing.dataset.row = row;
                    existing.dataset.col = col;
                    existing.style.top = (row * CELL + OFF) + 'px';
                    existing.style.left = (col * CELL + OFF) + 'px';
                }
            }
        });
    });

    map.addEventListener('click', (e) => {
        if (!e.target.closest('.placed-token') && selected) {
            selected.style.outline = '';
            selected = null;
        }
    });

    document.addEventListener('keydown', (e) => {
        if (!selected) return;
        const d = { ArrowUp:[-1,0], ArrowDown:[1,0], ArrowLeft:[0,-1], ArrowRight:[0,1] }[e.key];
        if (!d) return;
        e.preventDefault();
        const r = +selected.dataset.row + d[0], c = +selected.dataset.col + d[1];
        if (r < 0 || c < 0 || r >= rows || c >= cols) return;
        selected.dataset.row = r;
        selected.dataset.col = c;
        selected.style.top = (r * CELL + OFF) + 'px';
        selected.style.left = (c * CELL + OFF) + 'px';
    });

    // --- Глобальная функция для динамически добавленных ячеек ---
    window.bindInventoryCells = () => {
        document.querySelectorAll('.token-inventory-cell:not([data-bound])').forEach(cell => {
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

    // Если библиотека была вставлена сразу (не через AJAX), привязать сейчас
    if (document.querySelector('.token-inventory-cell')) {
        window.bindInventoryCells();
    }
});