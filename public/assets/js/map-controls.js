document.addEventListener('DOMContentLoaded', () => {
    const map  = document.querySelector('.map');
    const grid = document.querySelector('.grid');
    if (!map || !grid) return;

    const cells = [...grid.querySelectorAll('.cell')];

    const cols = window.getComputedStyle(grid).gridTemplateColumns.split(' ').length;
    const cellSize = cells[0] ? cells[0].offsetWidth : 50;
    cells.forEach((cell, i) => {
        cell.dataset.row = Math.floor(i / cols);
        cell.dataset.col = i % cols;
    });
    const maxRow = Math.ceil(cells.length / cols);

    let selected = null;

    function placeToken(data, row, col) {
        const t = document.createElement('div');
        t.className = 'token';
        t.dataset.tokenId = data.id;
        t.dataset.row = row;
        t.dataset.col = col;
        t.dataset.size = data.size || 'small';
        if (data.src) t.style.backgroundImage = `url('${data.src}')`;

        const span = data.size === 'big' ? 2 : 1;
        const margin = (cellSize - 40) / 2;
        const size = span * cellSize - margin * 2;
        t.style.width = t.style.height = size + 'px';
        t.style.top  = (row * cellSize + margin) + 'px';
        t.style.left = (col * cellSize + margin) + 'px';

        map.appendChild(t);
        return t;
    }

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
        });
    });

    function select(t) {
        if (selected) selected.classList.remove('selected');
        selected = t;
        if (selected) selected.classList.add('selected');
    }

    map.addEventListener('click', e => {
        if (e.target.classList.contains('token')) select(e.target);
        else select(null);
    });

    document.addEventListener('keydown', e => {
        if (!selected) return;
        const dir = { ArrowUp: [-1,0], ArrowDown: [1,0], ArrowLeft: [0,-1], ArrowRight: [0,1] }[e.key];
        if (!dir) return;
        e.preventDefault();

        const span = selected.dataset.size === 'big' ? 2 : 1;
        const row = +selected.dataset.row + dir[0];
        const col = +selected.dataset.col + dir[1];
        if (row < 0 || row + span > maxRow || col < 0 || col + span > cols) return;

        selected.dataset.row = row;
        selected.dataset.col = col;
        const margin = (cellSize - 40) / 2;
        selected.style.top  = (row * cellSize + margin) + 'px';
        selected.style.left = (col * cellSize + margin) + 'px';
    });
});