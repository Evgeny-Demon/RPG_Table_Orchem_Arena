
console.log('CHANGE-ACTIVE-MAP LOADED');
console.log('CHANGE ACTIVE MAP JS LOADED');

document.addEventListener('DOMContentLoaded', () => {

    // Подключение к Centrifugo
    const centrifuge = new Centrifuge(
        'ws://localhost:8000/connection/websocket'
    );

    // Подписка на канал компании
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


    // Получение публикаций Centrifugo
    sub.on('publication', async function(ctx) {

        console.log('CENTRIFUGO PUBLICATION:', ctx.data);

        if (ctx.data.action !== 'get-map') return;

        // Формирование GET-запроса
        const url = new URL('/get-active-map/', window.location.origin);

        url.searchParams.set('name_map', ctx.data.text);

        console.log('FETCH URL:', url.href);

        try {

            const response = await fetch(url, {
                method: 'GET'
            });

            console.log('GET STATUS:', response.status);
            console.log('GET URL:', response.url);
            console.log('GET REDIRECTED:', response.redirected);

            if (!response.ok) {
                throw new Error('Ошибка получения карты: ' + response.status);
            }

            // Получаем HTML новой карты
            const html = await response.text();

            console.log('GET RESPONSE:', html);

            // Преобразуем HTML в документ
            const parser = new DOMParser();

            const newDocument = parser.parseFromString(
                html,
                'text/html'
            );

            // Получаем новую карту
            const newMap = newDocument.querySelector('.map');

            // Получаем текущую карту игрока
            const currentMap = document.querySelector('.map');

            if (!newMap) {
                throw new Error('В полученном HTML отсутствует элемент .map');
            }

            if (!currentMap) {
                throw new Error('На странице игрока отсутствует элемент .map');
            }

            // Заменяем старую карту новой
            currentMap.replaceWith(newMap);
            document.querySelectorAll('.placed-token').forEach(token => {
    // Навешиваем обработчики на серверные токены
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
});

            console.log('ACTIVE MAP SUCCESSFULLY REPLACED');

        } catch (error) {

            console.error('GET MAP ERROR:', error);

            alert('GET MAP ERROR: ' + error.message);

        }
    });


    // Запуск Centrifugo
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

            try {

                const response = await fetch('change_active_map', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.text();

                const diagnostic =
                    'POST STATUS: ' + response.status +
                    '\nPOST URL: ' + response.url +
                    '\nPOST REDIRECTED: ' + response.redirected +
                    '\nPOST RESPONSE:\n' + result;

                console.log(diagnostic);

                alert(diagnostic);

            } catch (error) {

                console.error('POST ERROR:', error);

                alert('POST ERROR: ' + error.message);

            }
        });
    }

});
