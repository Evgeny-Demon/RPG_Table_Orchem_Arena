
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/player.css">
    <title>ORCHEM — Player</title>
</head>
<body>

<div class="player-container">

    <h1>Player <?php echo $this->session->get()['login']; ?></h1>

    <a href="/exit" class="exit-link">Выйти</a>

    <div class="connect-panel">

        <h2>Подключение к компании</h2>

        <form action="/connect_player_code" method="GET">

            <input
                type="text"
                name="connect_code"
                placeholder="CONNECT-XXXXX-XXXXX-XXXXX"
                minlength="31"
                maxlength="31"
                required
            >

            <button type="submit">Подключиться</button>

        </form>

    </div>

</div>

</body>
</html>
