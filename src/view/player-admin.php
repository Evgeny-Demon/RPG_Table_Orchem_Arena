<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="/assets/css/player-admin-person.css">
</head>
<body>
    <a href='/exit-player-admin'> выйти</a>
    <section class="admin-player-person">

            <h2>Создать персонажа</h2>

            <form method="POST" enctype="multipart/form-data">

                <input type="hidden" name="action_id" value="create-player-person">
                <input type="hidden" name="MAX_FILE_SIZE" value="2000000">

                <div class="form-group file-group">
                    <label for="person-file">Изображение</label>
                    <input
                        type="file"
                        name="file"
                        id="person-file"
                        accept="image/*"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="person-name">Имя</label>
                    <input
                        type="text"
                        name="name"
                        placeholder="Например: Артур Готье"
                        id="person-name"
                        required
                    >
                </div>
                <button>отправить</button>
            </form>
    </section>
</body>
</html>