<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\core\Request;
use app\core\Session;
use app\model\MapModel;

class DashboardPlayerCompainController implements ControllerInterface {

    private Request $request;
    private Session $session;
    private MapModel $model;

    public function __construct() {
        $this->request = new Request();
        $this->session = new Session();
        $this->model = new MapModel();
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
            require_once $path;
           require_once COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/chat-view/chat.php';
        } else {
        var_dump($_SESSION);

        require_once dirname(__DIR__) . '/compains' . '/' . $active_compain_name . '/player-panel-view/player.php';
        require_once COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/chat-view/chat.php';
        }
    }
}
