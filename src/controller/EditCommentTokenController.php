<?php

namespace app\controller;

use app\contracts\ControllerInterface;
use app\core\Request;
use app\model\TokenModel;

class EditCommentTokenController implements ControllerInterface {
    private Request $request;
    private TokenModel $tokenModel;

    public function __construct() {
        $this->request = new Request();
        $this->tokenModel = new TokenModel();
    }

    public function handle(): void {
        $token_id = (int)$this->request->getRequestKey('token_id');
        $comment = $this->request->getRequestKey('text');
        $this->tokenModel->setComment($token_id, $comment);
    }
}