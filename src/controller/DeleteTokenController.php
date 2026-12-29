<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\core\Session;
use app\core\Request;
use app\model\TokenModel;
use app\model\PlayerPersonModel;

class DeleteTokenController implements ControllerInterface {
    private Session $session;
    private Request $request;
    private TokenModel $model;
    private PlayerPersonModel $playerPersonModel;

    public function __construct() {
        $this->request = new Request();
        $this->session = new Session();
        $this->model = new TokenModel();
        $this->playerPersonModel = new PlayerPersonModel();
    }

    public function handle(): void {
        $active_compain_id = $this->session->get()['active_compain_id'];
        $active_compain_name = $this->session->get()['active_compain_name'];

        $token_name = $this->request->getRequestKey('token_name');
        $token_id = $this->request->getRequestKey('token_id');
        $this->model->deleteToken($token_name, $token_id, $active_compain_name);


        var_dump($_POST);

        
        $array_tokens = $this->model->selectTokenFromDB($active_compain_id);
        $array_players = $this->playerPersonModel->getAllPlayersPersonFromDb($active_compain_id);

        require_once COMPAIN_DIR . '/' . $active_compain_name . '/token-view/token-admin.php';
        require_once dirname(__DIR__) . '/view/tokenList.php';

    }
}