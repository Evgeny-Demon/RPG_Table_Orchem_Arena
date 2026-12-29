<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\core\Request;
use app\core\Session;
use app\Model\PlayerPersonModel;

class CreatePlayerPersonController implements ControllerInterface {
    private Request $request;
    private Session $session;
    private PlayerPersonModel $model;

    public function __construct() {
        $this->request = new Request();
        $this->session = new Session();
        $this->model = new PlayerPersonModel();
    }

    public function handle(): void {
        
        $player_id = $this->session->get()['id'];
        $name = $this->request->getRequestKey('name');
        $active_compain_id = $this->session->get()['active_compain_id'];
        $active_compain_name = $this->session->get()['active_compain_name'];
        $this->model->setPerson($active_compain_name, $active_compain_id, $name, $player_id);

        require_once dirname(__DIR__) . '/view/player-admin.php';
    }
}