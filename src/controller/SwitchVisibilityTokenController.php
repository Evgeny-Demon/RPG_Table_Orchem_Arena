<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\core\Request;
use app\model\TokenModel;

 class SwitchVisibilityTokenController implements ControllerInterface {
    private Request $request;
    private TokenModel $model;

    public function __construct() {
        $this->request = new Request();
        $this->model = new TokenModel();
    }

    public function handle(): void {

    $src = $this->request->getRequestKey('token_src');
error_log('src_len=' . strlen((string)$src));

        $token_id = $this->request->getRequestKey('token_id');
        $src = $this->request->getRequestKey('token_src');
        $vis = $this->model->switchVisibilityToken($token_id);
        $this->model->sendVisibilityWs($vis, $token_id, $src);
    }
 }