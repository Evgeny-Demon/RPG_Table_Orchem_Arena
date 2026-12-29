<?php

namespace app\controller;
use app\contracts\ControllerInterface;
use app\core\Request;
use app\model\TokenModel;
use app\core\Session;

class SaveTokenStateController implements ControllerInterface {

    private Request $request;
    private TokenModel $model;
    private Session $session;

    public function __construct() {
        $this->request = new Request();
        $this->model = New TokenModel();
        $this->session = new Session();
    }

    public function handle(): void {

        $token_id = $this->request->getRequestKey('token_id');
        $root_id = $this->model->getRootTokenId($token_id);

        if($root_id === $this->session->get()['id'] || $this->session->get()['role_id'] === 1) {

        $x = $this->request->getRequestKey('token_cordinats_x');
        $y = $this->request->getRequestKey('token_cordinats_y');
        $active_compain_id = $this->session->get()['active_compain_id'];
        $map_file = $this->request->getRequestKey('map_file');
        $this->model->moveToken($token_id, $x, $y, $active_compain_id);
        }
    }


}