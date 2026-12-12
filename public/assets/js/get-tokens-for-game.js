document.addEventListener('click', (e) => {
    const btn = e.target.closest('#getTokensForGame');
    if (!btn) return;

    const params = new URLSearchParams({
        action_id: '/get-tokens-for-game',
        map_file: document.getElementById('map_file').value
    });

    fetch(`${window.location.pathname}?${params.toString()}`, { cache: 'no-store' })
        .then(response => response.text())
        .then(html => {
            const slot = document.getElementById('tokens-slot');
            slot.innerHTML = html;
            window.bindInventoryCells();
        })
        .catch(error => console.error(error));
});