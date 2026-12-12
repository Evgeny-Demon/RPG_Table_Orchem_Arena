document.addEventListener('DOMContentLoaded', () => {
    const map  = document.querySelector('.map');
    const grid = document.querySelector('.grid');
    if (!map || !grid) return;

    const cells = [...grid.querySelectorAll('.cell')];

    // --- Авто-разметка сетки координатами (работает для любого размера) ---
    const cols = window.getComputedStyle(grid).gridTemplateColumns.split(' ').length;
    const cellSize = cells[0] ? cells[0].offsetWidth : 50;
    cells.forEach((cell, i) => {
        cell.dataset.row = Math.floor(i / cols);
        cell.dataset.col = i % cols;
    });
    const maxRow = Math.ceil(cells.length / cols);

    let selected = null;

    // --- Спавн токена на карту ---
    function placeToken(data, row, col) {
        const t = document.createElement('div');
        t.className = 'token';
        t.dataset.tokenId = data.id;
        t.dataset.row = row;
        t.dataset.col = col;
        if (data.src) t.style.backgroundImage = `url('${data.src}')`;

        const size = 40; // при желании масштабируй от data.size (small/medium/large)
        t.style.width = t.style.height = size + 'px';
        const off = (cellSize - size) / 2;
        t.style.top  = (row * cellSize + off) + 'px';
        t.style.left = (col * cellSize + off) + 'px';

        map.appendChild(t);
        return t;
    }

    // --- Drag & Drop: библиотека -> карта ---
    document.querySelectorAll('.token-card').forEach(card => {
        card.addEventListener('dragstart', e => {
            e.dataTransfer.setData('application/json', JSON.stringify({
                id:   card.dataset.tokenId,
                src:  card.dataset.tokenSrc,
                size: card.dataset.tokenSize
            }));
            e.dataTransfer.effectAllowed = 'copy';
        });
    });

    cells.forEach(cell => {
        cell.addEventListener('dragover', e => {
            e.preventDefault();
            cell.classList.add('drag-over');
        });
        cell.addEventListener('dragleave', () => cell.classList.remove('drag-over'));
        cell.addEventListener('drop', e => {
            e.preventDefault();
            cell.classList.remove('drag-over');
            const raw = e.dataTransfer.getData('application/json');
            if (!raw) return;

            const t = placeToken(JSON.parse(raw), +cell.dataset.row, +cell.dataset.col);
            select(t);
            // TODO: отправить в БД / Centrifugo: t.dataset.tokenId, row, col
        });
    });

    // --- Выбор токена кликом ---
    function select(t) {
        if (selected) selected.classList.remove('selected');
        selected = t;
        if (selected) selected.classList.add('selected');
    }

    map.addEventListener('click', e => {
        if (e.target.classList.contains('token')) select(e.target);
        else select(null);
    });

    // --- Перемещение стрелками ---
    document.addEventListener('keydown', e => {
        if (!selected) return;
        const dir = { ArrowUp: [-1,0], ArrowDown: [1,0], ArrowLeft: [0,-1], ArrowRight: [0,1] }[e.key];
        if (!dir) return;
        e.preventDefault();

        const row = +selected.dataset.row + dir[0];
        const col = +selected.dataset.col + dir[1];
        if (row < 0 || row >= maxRow || col < 0 || col >= cols) return; // за краем не пускаем

        selected.dataset.row = row;
        selected.dataset.col = col;
        const off = (cellSize - 40) / 2;
        selected.style.top  = (row * cellSize + off) + 'px';
        selected.style.left = (col * cellSize + off) + 'px';

        // TODO: сюда же — отправка новых координат через Centrifugo
    });
});