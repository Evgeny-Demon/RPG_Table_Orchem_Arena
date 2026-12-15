<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\core\Request;
use app\core\Session;
use app\model\MapModel;
use app\model\TokenModel;

class DashboardPlayerCompainController implements ControllerInterface {

    private Request $request;
    private Session $session;
    private MapModel $model;
    private TokenModel $tokenModel;

    public function __construct() {
        $this->request = new Request();
        $this->session = new Session();
        $this->model = new MapModel();
        $this->tokenModel = new TokenModel();
    }

    public function handle(): void {
        
        $gameId = $this->request->getParam('game_id') ?? null;
        $keyGetRequest = key($this->request->getRequestGet());
        $active_compain_name= $this->session->get()["companies"][$keyGetRequest]['name'];

        $this->session->set('active_compain_name', $active_compain_name);
        $this->session->set('active_compain_id', $gameId);

        $activeMap = $this->model->getActiveMapNameFromDb($active_compain_name);
        $path = \COMPAIN_DIR . '/' . $active_compain_name . '/maps-view/' . $activeMap . '.php';
        if(!empty($activeMap && is_file($path))) {

        $placedTokens = $this->tokenModel->selectPlacedTokens($this->session->get()['active_compain_id']);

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
             
            /*$placedTokens = $this->tokenModel->selectTokenFromDB($this->session->get()['active_compain_id']);
            require_once dirname(__DIR__) . '/view/tokenListIngame.php'; */
           require_once COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/chat-view/chat.php';
        } else {
        var_dump($_SESSION);

        require_once dirname(__DIR__) . '/compains' . '/' . $active_compain_name . '/player-panel-view/player.php';
        require_once COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/chat-view/chat.php';
        }
    }
}
