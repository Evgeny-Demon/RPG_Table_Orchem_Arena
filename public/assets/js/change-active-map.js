console.log('CHANGE-ACTIVE-MAP LOADED');
console.log('CHANGE ACTIVE MAP JS LOADED');

document.addEventListener('DOMContentLoaded', () => {

    const centrifuge = new Centrifuge(
        'ws://localhost:8000/connection/websocket'
    );

    const sub = centrifuge.newSubscription(String(activeCompanyId));

    centrifuge.on('connected', ctx => {
        console.log('CENTRIFUGO CONNECTED:', ctx);
    });

    centrifuge.on('connecting', ctx => {
        console.log('CENTRIFUGO CONNECTING:', ctx);
    });

    centrifuge.on('disconnected', ctx => {
        console.log('CENTRIFUGO DISCONNECTED:', ctx);
    });

    sub.on('subscribed', ctx => {
        console.log('CENTRIFUGO SUBSCRIBED:', ctx);
    });

    sub.on('error', ctx => {
        console.error('CENTRIFUGO SUBSCRIPTION ERROR:', ctx);
    });

    sub.on('publication', async function(ctx) {

        console.log('CENTRIFUGO PUBLICATION:', ctx.data);

        if (ctx.data.action !== 'get-map') return;

        const url = new URL(window.location.href);

        url.searchParams.set('action_id', 'get-active-map');
        url.searchParams.set('name_map', ctx.data.text);

        const response = await fetch(url, {
            method: 'GET'
        });

        console.log('GET STATUS:', response.status);
        console.log('GET URL:', response.url);

        const html = await response.text();

        console.log('GET RESPONSE:', html);

        location.reload();
    });

    // Запуск Centrifugo — аналогично chat.js
    sub.subscribe();
    centrifuge.connect();

    // POST-запрос мастера
    const changeMapActiveBtn = document.getElementById('changeActiveMapBtn');

    if (changeMapActiveBtn) {

        changeMapActiveBtn.addEventListener('click', async() => {

            const formData = new FormData();

            formData.append('action_id', 'change_active_map');

            const nameMap = document.getElementById('map_file').value;

            formData.append('map_file', nameMap);

            const response = await fetch('change_active_map', {
                method: 'POST',
                body: formData
            });

            console.log('Запрос отправлен');
        });
    }

});