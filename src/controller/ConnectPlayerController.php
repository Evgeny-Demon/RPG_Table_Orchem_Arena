<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\model\AuthorizationModel;
use app\core\Database;
use app\core\Request;
use app\core\Session;
use app\model\MapModel;
use app\model\TokenModel;

class ConnectPlayerController implements ControllerInterface {
    private object $authorizationModel;
    private object $mapModel;
    private object $request;
    private Session $session;
    private TokenModel $tokenModel;
    
    public function __construct() {
        $this->authorizationModel = new AuthorizationModel(new Database());
        $this->mapModel = new MapModel();
        $this->tokenModel = new TokenModel();
        $this->request = new Request(); 
        $this->session = new Session();
    }

    public function handle(): void {
        $token = $this->request->getRequestGet()['connect_code'];
        if($this->authorizationModel->connectPlayer((string)$token)) {

            $active_compain_name = $this->session->get()['active_compain_name'];
            $activeMap = $this->mapModel->getActiveMapNameFromDb($active_compain_name);
            
            //закладываем на будущее чтобы при выходе из игры игрок мог увидеть в списке
            //компаний компанию из которой он вышел
            $this->authorizationModel->LoadPlayerCompain();

                if(!empty($activeMap)) {
        $path = \COMPAIN_DIR . '/' . $active_compain_name . '/maps-view/' . $activeMap . '.php';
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
                    require_once COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/chat-view/chat.php';
                } else {
                    require_once COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/player-panel-view/player.php';
                    require_once COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/chat-view/chat.php';
                }
            
        } else {
            
            require_once dirname(__DIR__) . '/view/playerAutorizationCompain.php';  
            require_once dirname(__DIR__) . '/view/compainlist.php';                      
        }
    }
}
