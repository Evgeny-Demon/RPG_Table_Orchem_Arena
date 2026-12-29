<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\core\Session;
use app\core\Request;
use app\model\TokenModel;
use app\model\PlayerPersonModel;

class CreateTokenController implements ControllerInterface {

    private Session $session;
    private Request $request;
    private TokenModel $model;
    private PlayerPersonModel $playerPersonModel;

    public function __construct() {
        $this->session = new Session();
        $this->request = new Request();
        $this->model = new TokenModel();
        $this->playerPersonModel = new PlayerPersonModel();
    }

    public function handle(): void {
        $active_compain_id = $this->session->get()['active_compain_id'];
        $master_id = $this->session->get()['id'];
        $active_compain_name = $this->session->get()['active_compain_name'];
        

        $this->model->createToken($active_compain_id, $active_compain_name, $master_id);
        $array_tokens = $this->model->selectTokenFromDB($active_compain_id);
        $array_players = $this->playerPersonModel->getAllPlayersPersonFromDb($active_compain_id);
        require_once COMPAIN_DIR . '/' . $active_compain_name . '/token-view/token-admin.php';
        require_once dirname(__DIR__) . '/view/tokenList.php';
        var_dump($_POST);
    }
}