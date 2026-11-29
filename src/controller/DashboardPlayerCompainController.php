<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\core\Request;
use app\core\Session;

class DashboardPlayerCompainController implements ControllerInterface {

    private Request $request;
    private Session $session;

    public function __construct() {
        $this->request = new Request();
        $this->session = new Session();
    }

    public function handle(): void {
        $gameId = $this->request->getParam('game_id') ?? null;
        $keyGetRequest = key($this->request->getRequestGet());
        $key = $this->session->get()["companies"][$keyGetRequest]['name'];

        $active_compain_name = $key;
        $this->session->set('active_compain_name', $key);
        $this->session->set('active_compain_id', $gameId);
        var_dump($_SESSION);

        require_once dirname(__DIR__) . '/compains' . '/' . $key . '/player-panel-view/player.php';
        require_once COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/chat-view/chat.php';
        
    }
}
