
function initializeToken() {

    const token = document.getElementById('token');

    if (!token) {
        console.warn('TOKEN NOT FOUND');
        return;
    }

    const map = token.parentElement;
    const grid = map.querySelector('.grid');

    if (!grid) {
        console.warn('GRID NOT FOUND');
        return;
    }

    const cellSize = 50;
    const tokenSize = 40;
    const padding = (cellSize - tokenSize) / 2;

    // Перетаскивание мышью
    token.addEventListener('mousedown', function (event) {
        event.preventDefault();

        const mapRect = map.getBoundingClientRect();

        const startLeft = token.offsetLeft;
        const startTop = token.offsetTop;

        const offsetX = event.clientX - (mapRect.left + startLeft);
        const offsetY = event.clientY - (mapRect.top + startTop);

        token.style.cursor = 'grabbing';

        function onMouseMove(event) {

            let x = event.clientX - mapRect.left - offsetX;
            let y = event.clientY - mapRect.top - offsetY;

            x = Math.round((x - padding) / cellSize) * cellSize + padding;
            y = Math.round((y - padding) / cellSize) * cellSize + padding;

            const maxX = grid.offsetWidth - tokenSize - padding;
            const maxY = grid.offsetHeight - tokenSize - padding;

            x = Math.max(padding, Math.min(x, maxX));
            y = Math.max(padding, Math.min(y, maxY));

            token.style.left = x + 'px';
            token.style.top = y + 'px';
        }

        function onMouseUp() {

            token.style.cursor = 'grab';

            document.removeEventListener('mousemove', onMouseMove);
            document.removeEventListener('mouseup', onMouseUp);
        }

        document.addEventListener('mousemove', onMouseMove);
        document.addEventListener('mouseup', onMouseUp);
    });

    // Движение токена стрелками клавиатуры
    document.addEventListener('keydown', function (event) {

        const keys = ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'];

        if (!keys.includes(event.key)) return;

        event.preventDefault();

        let x = token.offsetLeft;
        let y = token.offsetTop;

        switch (event.key) {
            case 'ArrowUp':
                y -= cellSize;
                break;
            case 'ArrowDown':
                y += cellSize;
                break;
            case 'ArrowLeft':
                x -= cellSize;
                break;
            case 'ArrowRight':
                x += cellSize;
                break;
        }

        const maxX = grid.offsetWidth - tokenSize - padding;
        const maxY = grid.offsetHeight - tokenSize - padding;

        x = Math.max(padding, Math.min(x, maxX));
        y = Math.max(padding, Math.min(y, maxY));

        token.style.left = x + 'px';
        token.style.top = y + 'px';
    });

    token.style.cursor = 'grab';

    console.log('TOKEN INITIALIZED');
}

// Первоначальная инициализация
document.addEventListener('DOMContentLoaded', initializeToken);
