<?php

namespace app\model;

use app\core\Request;
use app\core\Database;
use app\core\Session;

class CompainModel {
    
    private object $request;
    private string $targetDir;
    private array $arrayDir = ['tokens/', 'token-view/', 'maps/', 'chat-view/', 'maps-view/', 'avatar/', 'player-persons/', 'player-panel-view/', 'admin-panel-view/'];
    private int $compainKey;
    private object $db;
    private object $session;


    public function __construct(Database $database) {
        $this->request = new Request();
        $this->db = $database->connectDataBase();
        $this->session = new Session();

    }

    //слздание компании -------------
    private function setFile() : void {
    
        if (!isset($_FILES['file'])) {
            return;
        }
        if ($_FILES['file']['size'] > \MAX_FILE_SIZE) {
            echo "слишком большой файл";
            return;
        }
        if (!in_array($_FILES['file']['type'], \ALLOWED_FILE_TYPES)) {
            echo "неверный тип файла";
            return;
    }

    $target_file = $this->targetDir . 'avatar/' . basename($_FILES['file']['name']);
    $tmp_name = $_FILES['file']['tmp_name'];
    
    move_uploaded_file($tmp_name, $target_file);
    }

    private function setCompainInDB() : void {
        $compainName = $this->request->getRequestKey('name');
        $masterID = $this->session->get()['id'];
        $sqlInsert = 'INSERT into table_arena.compains (id_master, name, chat) VALUES (:id_mas, :comp_name, :chat);';
        $stml = $this->db->prepare($sqlInsert);
        $chatName = 'Игра началась...';
        $stml->execute([':id_mas' => $masterID, ':comp_name' => $compainName, ':chat' => $chatName]);

        //берем первичный ключ компании
        $selectIDcompain = "SELECT max(game_id) as game_id FROM table_arena.compains";
        $stmt = $this->db->prepare($selectIDcompain);
        $stmt->execute();
        /*$idCompain = $stmt->fetch(\PDO::FETCH_ASSOC);

        //кладем первичный ключ в таблицу разрешений для игроков
        $insert_ID_compain_in__players_rights = "INSERT INTO table_arena.players_rights (game_id) VALUES (:game_id)";
        $stmt = $this->db->prepare($insert_ID_compain_in__players_rights);
        $stmt->execute([':game_id' => $idCompain['game_id']]);*/
        
    }

    private function selectChatIdFromDb() : int {
        $sql = "SELECT max(game_id) from table_arena.compains";
        $stmt =  $this->db->prepare($sql);
        $stmt->execute();

        $gameId = (int)$stmt->fetchColumn();
        return $gameId;
    }

    private function createMasterAdminView() : void {
        $fileName = 'admin.php';
        $compainName = $this->request->getRequestKey('name');
        $filePath = dirname(__DIR__) . '/compains/' . $compainName . '/' . array_pop($this->arrayDir) . $fileName;


$content = <<<HTML
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/admin-dashboard.css">
    <title>ORCHEM — Администрирование</title>
</head>
<body>

<header class="topbar">
    <div class="brand">ORCHEM</div>

    <div class="topbar-right">
        <span>{$compainName}</span>
        <a href="/exit-compain">Выйти</a>
    </div>

    <div class="topbar-left">
    <a href="/admin-dashboard-create-token">Перейти к созданию токенов</a>
    </div>

    <div class="topbar-left">
    <a href="/admin-dashboard-create-event">Перейти к созданию карточек событий</a>
    </div>

    <div class="topbar-left">
    <a href="/admin-dashboard-get-notebook-master">Перейти к заметкам мастера</a>
    </div>

    <div class="topbar-left">
    <a href="/get-handbook-game">Перейти к разделу с правилами</a>
    </div>

    <div class="topbar-center">
    <button type="button" id="copyTokenBtn">Скопировать ключ компании</button>
    </div>

</header>

<main class="dashboard">

    <section class="create-panel">

        <div class="panel-title">
            <h1>Создать карту</h1>
        </div>

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden" name="action_id" value="create-map">
            <input type="hidden" name="MAX_FILE_SIZE" value="5000000">

            <div class="form-group map-name">
                <label for="map-name">Название</label>
                <input
                    type="text"
                    name="name"
                    id="map-name"
                    placeholder="Название карты"
                    required
                >
            </div>

            <div class="form-group">
                <label for="x">Ширина</label>
                <select name="x" id="x" required>
                    <option value="10">10</option>
                    <option value="15">15</option>
                    <option value="20" selected>20</option>
                    <option value="25">25</option>
                    <option value="30">30</option>
                    <option value="40">40</option>
                </select>
            </div>

            <div class="form-group">
                <label for="y">Высота</label>
                <select name="y" id="y" required>
                    <option value="10" >10</option>
                    <option value="15">15</option>
                    <option value="20" selected>20</option>
                    <option value="25">25</option>
                    <option value="30">30</option>
                    <option value="35">35</option>
                    <option value="40">40</option>
                    <option value="50">50</option>
                </select>
            </div>

            <div class="form-group file-group">
                <label for="map-file">Изображение</label>
                <input
                    type="file"
                    name="file"
                    id="map-file"
                    accept="image/*"
                    required
                >
            </div>

            <button type="submit">Создать</button>

        </form>

    </section>

</main>
    <script src="/assets/js/copy-compain-token.js" defer></script>
</body>
</html>
HTML;

        file_put_contents($filePath, $content);
    }


    private function createPlayerPanelView() : void {
        $fileName = 'player.php';
        $compainName = $this->request->getRequestKey('name');
        $filePath = dirname(__DIR__) . '/compains/' . $compainName . '/player-panel-view/' . $fileName;


$content = <<<HTML
    
<link rel="stylesheet" href="/assets/css/player-wait.css">

<div class="game-waiting">
    <a class="exit-compain" href="/exit-compain">Выйти</a>
    <p>
        Мастер готовит мир к вашему приключению.
    </p>
    <a class="exit-compain" href='/get-player-admin'>Можно пока добавить имя персонажа и раскидать характеристики</a>
    <p class="waiting-status">
        Ожидание начала игры...
    </p>
</div>

HTML;

        file_put_contents($filePath, $content);
    }
    
    private function createChatView() : void {
        $compainName = $this->request->getRequestKey('name');
        $filePathView = COMPAIN_DIR . '/' .  $compainName . '/chat-view/' . 'chat.php';
    //подключение ай ди компании для идентификации чата
    $chat_id = $this->selectChatIdFromDb();
    $session_compain_id = json_encode($chat_id);

$contentChatView = <<<'HTML'
<script>
    const activeCompanyId =
HTML
. $session_compain_id .
<<<'HTML'
;
</script>
<head>
    <link rel="stylesheet" href="/assets/css/chat.css">
</head>

<aside class="company-chat">

    <header class="company-chat__header">
        <h2>Чат компании</h2>
        <span>Общий канал</span>
    </header>

    <section
        class="company-chat__messages"
        id="companyChatMessages"
        aria-live="polite"
    >
        <div class="company-chat__empty">
            Здесь пока нет сообщений
        </div>
    </section>

    
<form id="companyChatForm">
    <input type="hidden" name="action_id" value="write-chat">

    <textarea
        name="write-chat"
        placeholder="Введите сообщение"
        required
        rows="1"
    ></textarea>

    <button type="submit">Отправить</button>
</form>


</aside>

<script src="https://unpkg.com/centrifuge@5.4.0/dist/centrifuge.js"></script>
<script src="/assets/js/chat.js"></script>
HTML;

file_put_contents($filePathView, $contentChatView);

        }

    private function createAdminTokenView() : void {
        $fileName = 'token-admin.php';
        $compainName = $this->request->getRequestKey('name');
        $filePath = COMPAIN_DIR . '/' . $compainName . '/token-view/' . $fileName;

        $content = <<<HTML
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создание токена</title>
    <link rel="stylesheet" href="/assets/css/token-admin.css">
</head>

<body>

    <div class="token-container">

        <div class="token-topbar">
            <h1>ORCHEM</h1>
            <a href="/exit-to-dashboard-master-compain">
                Выйти из панели создания токенов
            </a>
        </div>

        <section class="token-panel">

            <h2>Создать токен</h2>

            <form method="POST" enctype="multipart/form-data">

                <input type="hidden" name="action_id" value="create-token">
                <input type="hidden" name="MAX_FILE_SIZE" value="2000000">

                <div class="form-group file-group">
                    <label for="token-file">Изображение</label>
                    <input
                        type="file"
                        name="file"
                        id="token-file"
                        accept="image/*"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="token-name">Имя</label>
                    <input
                        type="text"
                        name="name"
                        placeholder="Например: Артур Готье"
                        id="token-name"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="master-comment">Комментарий мастера</label>
                    <textarea
                    name="master-comment"
                    id="master-comment"
                    rows="3"
                    placeholder="Как у него дела?"
                ></textarea>
                </div>

                <div class="form-group">
                    <label for="token-size">Размер токена</label>
                    <select name="size" id="token-size" required>
                        <option value="small">Маленький</option>
                        <option value="big">Большой</option>
                    </select>
                </div>

                <button type="submit">Создать токен</button>

            </form>

        </section>

    </div>
        <script src="/assets/js/token-placeholder.js"></script>
HTML;

    file_put_contents($filePath, $content); 
    }

    public function createCompain() : void {
        $compainName = $this->request->getRequestKey('name');
        $this->targetDir = COMPAIN_DIR . '/' . $compainName . '/';
        mkdir($this->targetDir, 0777, true);

        foreach ($this->arrayDir as $v) {
            mkdir($this->targetDir . $v, 0777, true);
        }

        $this->setFile();
        $this->setCompainInDB();
        $this->createMasterAdminView();
        $this->createAdminTokenView();
        $this->createPlayerPanelView();
        $this->createChatView();
        
    }

    //удаление компании -------------
    private function delCompainInDB() {
        $compainName = $this->request->getRequestKey('name');
        $compainID = $this->request->getRequestKey('game_id');
        $sqlDelete = 'DELETE FROM table_arena.compains WHERE game_id = :game_id;';
        $stmt = $this->db->prepare($sqlDelete);
        $stmt->execute([':game_id' => $compainID]);
    }

public function delCompain() {
    $compainName = $this->request->getRequestKey('name');

    $arrayCompainDir = scandir(\COMPAIN_DIR);
    for($i = 0; $i < count($arrayCompainDir); $i++) {
        // Проверяем совпадение имени компании
        if($compainName === $arrayCompainDir[$i]) {
            
            
            foreach($this->arrayDir as $j) {
                // Собираем точный путь к подпапке компании (используем имя папки, а не индекс $i)
                $subDirPath = \COMPAIN_DIR . '/' . $arrayCompainDir[$i] . '/' . $j;
                
                if (file_exists($subDirPath) && is_dir($subDirPath)) {
                    // Сканируем файлы внутри этой подпапки
                    $files = scandir($subDirPath);
                    
                    foreach($files as $file) {
                        // Пропускаем системные точки
                        if ($file === '.' || $file === '..') {
                            continue;
                        }
                        
                        // Полный путь к конкретной картинке или файлу
                        $fullFilePath = $subDirPath . $file;
                        
                        if (is_file($fullFilePath)) {
                            unlink($fullFilePath); // Удаляем файл
                        }
                    }
                    // После того как все файлы удалены, удаляем пустую подпапку
                    rmdir($subDirPath);
                }
            }
            
            // В самом конце, когда все внутренние папки стёрты, удаляем корень компании
            $companyRootPath = \COMPAIN_DIR . '/' . $arrayCompainDir[$i];
            rmdir($companyRootPath);
            
            break; // Компания удалена, останавливаем главный цикл for
        }
    }

    $this->delCompainInDB();
}

} 
    