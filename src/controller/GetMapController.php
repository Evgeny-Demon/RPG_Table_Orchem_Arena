<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\core\Request;
use app\core\Session;
use app\model\TokenModel;
use app\core\Database;

class GetMapController implements ControllerInterface {

    private object $session;
    private object $request;
    

    private TokenModel $model;
    private \PDO $db;

    public function __construct() {
        $this->session = new Session();
        $this->request = new Request();
        $this->model = new TokenModel();
        $this->db = New Database()->connectDataBase();

    }

    public function handle() : void {
        //показываем картинку
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    if ($path === '/map-image') {
        $this->showImage();
        return;
    }
        
        //подключаем сетку
        $companyName = $this->session->get()['active_compain_name'];
        $mapName = $this->request->getRequestGet()['name'];
        $path = \VIEW_COMPAIN_DIR . $companyName . '/maps-view/' . $mapName;

        $placedTokens = $this->model->selectPlacedTokens($this->session->get()['active_compain_id']);

        if (!empty($placedTokens)) {
    foreach ($placedTokens as &$t) {
        $src = '';
        $name = $t['token_name'] ?? '';
        if ($name !== '') {
            $tokenDir = rtrim(COMPAIN_DIR, '/') . '/' . ($_SESSION['active_compain_name'] ?? '') . '/tokens/';
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $candidate = $tokenDir . $name . '.' . $ext;
                if (is_file($candidate) && is_readable($candidate)) {
                    $mime = $ext === 'jpg' ? 'jpeg' : $ext;
                    $src = 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($candidate));
                    break;
                }
            }
        }
        $t['token_src'] = $src;
    }
    unset($t);
}
        
        require_once $path;



        //подключение чата
        require_once COMPAIN_DIR . '/' . $companyName . '/chat-view/chat.php';



        
    }


    private function showImage() : void {

        $company = $this->session->get()['active_compain_name'];
        $fileName = basename($_GET['name']);

        $path = \COMPAIN_DIR . '/' . $company . '/maps/' . $fileName;

        $mimeType = mime_content_type($path);

        header('Content-Type: ' . $mimeType);

        readfile($path);
        exit;
    }
}