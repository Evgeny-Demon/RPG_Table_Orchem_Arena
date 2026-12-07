<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\model\AuthorizationModel;
use app\core\Database;
use app\core\Request;
use app\core\Session;
use app\model\MapModel;

class ConnectPlayerController implements ControllerInterface {
    private object $authorizationModel;
    private object $mapModel;
    private object $request;
    private Session $session;
    
    public function __construct() {
        $this->authorizationModel = new AuthorizationModel(new Database());
        $this->mapModel = new MapModel();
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
                    require_once \COMPAIN_DIR . '/' . $active_compain_name . '/maps-view/' . $activeMap . '.php';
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
