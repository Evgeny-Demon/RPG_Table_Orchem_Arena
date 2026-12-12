<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\core\Request;
use app\core\Session;
use app\model\TokenModel;


class GetTokensForGameController implements ControllerInterface {

    private Request $request;
    private Session $session;
    private TokenModel $model;

    public function __construct() {
        $this->request = new Request();
        $this->session = new Session();
        $this->model = new TokenModel();
    }

    public function handle(): void {

        $active_compain_name = $this->session->get()['active_compain_name'];
        $active_compain_id = $this->session->get()['active_compain_id'];
        $array_tokens = $this->model->selectTokenFromDB($active_compain_id);
        
        require_once dirname(__DIR__) . '/view/tokenListIngame.php';
    }
}