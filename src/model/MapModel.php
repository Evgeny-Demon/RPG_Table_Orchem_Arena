<?php

namespace app\model;

use app\core\Request;
use app\core\Session;
use app\core\Database;

class MapModel {

    private object $request;
    private object $session;
    private object $db;
    private object $centrifugo;

    public function __construct() {
        $this->request = new Request();
        $this->session = new Session();
        $this->db = new Database()->connectDataBase();
        $this->centrifugo = new \phpcent\Client("http://orchem-centrifugo:8000/api");
        $this->centrifugo->setApiKey("orchem_dev_api_key");
    }

    //создание карты -------------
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
        $path = \COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/' . 'maps/' . basename($_FILES['file']['name']);
        $tmp_name = $_FILES['file']['tmp_name'];
        move_uploaded_file($tmp_name, $path);
    }

    public function createMap() : void {
        $this->setFile();

        $path = \COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/' . 'maps-view/' . $this->request->getRequestKey('name') . '.php'; 
        $fileName = basename($_FILES['file']['name']);
        $urlPath = \VIEW_COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/' . 'maps/' . $fileName;
        $nameMap = $this->request->getRequestPost()['name'];
        

        //параметры сетки бояч
        
        $x = $this->request->getRequestKey('x'); //ширина
        $y = $this->request->getRequestKey('y'); //высота
        $cellSize = 50; 
        $totalCells = $x * $y;
        $stringTotalCells = '';
        //генерация ячеек сетки боя
        for ($i = 0; $i < $totalCells; $i++) {
                $stringTotalCells .= '<div class="cell"></div>';
        }
        //генерация кнопки удаления карты
        $active_compain_id = (string)$this->session->get()['active_compain_id'];

        $masterRoot = '<?php if ($this->session->get()["role_id"] == 1): ?>';
        $masterRootEnd = '<?php endif; ?>';

        $playerRoot = '<?php if ($this->session->get()["role_id"] == 2): ?>';
        $playerRootEnd = '<?php endif; ?>';
        
        $roleId = '<?= (int)$this->session->get()["role_id"] ?>';
        $toolbarContent = <<<HTML
<script>
const activeCompanyId ={$active_compain_id};
window.__USER_ROLE = {$roleId};
</script>
<input type="hidden" id="map_file" value="{$nameMap}">
<header class="map-toolbar">
{$masterRoot}
<form action="/delete-map" method="POST">
<input type="hidden" name="action_id" value="delete-map">
<input type="hidden" name="map_file" value="{$nameMap}">
<input type="hidden" name="image_file" value="{$fileName}">
<button type="submit">Удалить карту</button>
</form>

<div class="topbar-center">
<button type="button" id="changeActiveMapBtn">Cделать карту активной</button>
</div>

<div class="topbar-center">
<button type="button" id="getTokensForGame">Поднять библиотеку токенов</button>
</div>

<a href="/exit-to-dashboard-master-compain">Выйти из карты</a>
{$masterRootEnd}
{$playerRoot}
<a href='/get-player-admin'>Перейти на панель игрока</a>
<a href="/exit-compain">Выйти из компании</a>
{$playerRootEnd}
<script src="https://unpkg.com/centrifuge@5.4.0/dist/centrifuge.js"></script>
<script src="/assets/js/change-active-map.js" defer></script>
<script src="/assets/js/tokens-inventory.js"></script>
<script src="/assets/js/get-tokens-for-game.js" defer></script>
</header>
HTML;

$tokensHtml = <<<'TOKEN'
<?php $isPlayer = ($this->session->get()['role_id'] == 2);
if(!empty($placedTokens)): foreach ($placedTokens as $t):
    $visibility = filter_var($t['visibility'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $x = (int)($t['token_cordinats_x'] ?? 0);
    $y = (int)($t['token_cordinats_y'] ?? 0);
    $src = $t['token_src'] ?? '';
    if ($isPlayer && !$visibility) {
        continue;
        }
$size   = $t['size'] ?? 'small';
$isBig  = ($size === 'big');
$sizePx = $isBig ? 90 : 40;
?>
<div class="placed-token"
     data-token-id="<?= (int)($t['token_id'] ?? 0) ?>"
     data-token-src="<?= htmlspecialchars($src, ENT_QUOTES, 'UTF-8') ?>"
     data-row="<?= $y ?>"
     data-col="<?= $x ?>"
     data-size="<?= htmlspecialchars($size, ENT_QUOTES, 'UTF-8') ?>"
     draggable="true"
     style="position:absolute;z-index:2;width:<?= $sizePx ?>px;height:<?= $sizePx ?>px;border-radius:50%;
            top:<?= $y * 50 + 5 ?>px;left:<?= $x * 50 + 5 ?>px;
            cursor:grab;user-select:none;background-size:cover;background-position:center;
            background-repeat:no-repeat;transition:top .25s ease,left .25s ease;
            <?= $src ? 'background-image:url(&quot;' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '&quot;);' : 'background-color:#ff4444;' ?>">
</div>

<?php endforeach; endif; ?>
TOKEN;

        $mapWidth = $x * 50 + 2;
        $mapHeight = $y * 50 + 2;
        //генерация страницы по параметрам
        $content = <<<HTML
        <!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orchem Arena map</title>

    <link rel="stylesheet" href="/assets/css/map.css">
    
</head>
<body>
    {$toolbarContent}
    
    <div class="map" style="
    position: relative;
    width: {$mapWidth}px;
    height: {$mapHeight}px;
">
        <img src="/map-image?name={$fileName}"
        class="map-background"
        id="mapBackground"
        alt="Игровая карта"
        draggable="false">

        <div
    class="grid"
    style="
        grid-template-rows: repeat({$y}, 50px);
        grid-template-columns: repeat({$x}, 50px);
    "
        >
         {$stringTotalCells}
        </div> 
        {$tokensHtml}
    </div>
    
    <div id="tokens-slot"></div>
</body>
</html>
HTML;
        file_put_contents($path, $content);

    }


    //удаление карты
    public function delMap(): void {
        $keyForMap = $this->request->getRequestKey('image_file');
        $pathImg = COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/maps/' . $keyForMap;
        unlink($pathImg);

        $keyForHTML = $this->request->getRequestKey('map_file');
        $pathHTML = COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/maps-view/' . $keyForHTML . '.php';
        unlink($pathHTML);
    }

    public function setActiveMapNameInDB(): void {
        $name = $this->request->getRequestKey('map_file');
        $compainId = $this->session->get()['active_compain_id'];
        $sql = "UPDATE compains SET active_map = :name where game_id = :game_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':name' => $name, ':game_id' => $compainId]);
        
        $this->sendWS($name);
        $this->sendJsonResponse();
    }

    public function getActiveMapNameFromDb($active_compain_name): mixed {
        $sql = "SELECT active_map from table_arena.compains WHERE name = :compain_name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':compain_name' => $active_compain_name]);
        $map = $stmt->fetch();
        $map = $map['active_map'] ?? null;
        return $map;
    }
    
    //веб сокет - отправка наверх на фронтенд названия активной карты
    public function sendWS(string $row) : void {
        $active_compain_id = $this->session->get()['active_compain_id'];
        $this->centrifugo->publish((string)$active_compain_id, [
            'action' => 'get-map',
            'text' => $row ?? '']);
    }

    private function sendJsonResponse() : void {
        header('Content-type: application/json; charset=utf-8');
        echo json_encode(['status' => 'ok']);
    }

}