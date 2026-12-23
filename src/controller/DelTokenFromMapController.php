<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\model\TokenModel;
use app\core\Request;
use app\core\Session;


class DelTokenFromMapController implements ControllerInterface {
    private TokenModel $model;
    private Request $request;
    private Session $session;

    public function __construct() {
        $this->request = new Request();
        $this->model = new TokenModel();
        $this->session = new Session();
    }

    public function handle(): void {
        $token_id = $this->request->getRequestKey('token_id');
        $active_compain_ID = $this->session->get()['active_compain_id'];
        
        if($this->session->get()['role_id'] === 1) {
        $this->model->moveToken($token_id, '-1', '-1', $active_compain_ID);
        }

        if($this->session->get()['role_id'] === 2) {
            $token_information_array = $this->model->getCoordinatsToken($token_id);
            $this->model->moveToken($token_id, $token_information_array['token_cordinats_x'], 
            $token_information_array['token_cordinats_y'], 
            $active_compain_ID);
    }
} 

}