<?php

namespace app\controller;
use app\contracts\ControllerInterface;
use app\core\Request;
use app\core\Session;
use app\model\TokenModel;

class GetActiveMapController implements ControllerInterface {
    private Request $request;
    private Session $session;
    private TokenModel $tokenModel;

    public function __construct() {
        $this->request = new Request();
        $this->session = new Session();
        $this->tokenModel = new TokenModel();
    }

    public function handle(): void {
        
        if ($this->session->get()['role_id'] == 2) {

        $name_map = $this->request->getRequestGet()['name_map'];
        $active_compain_mame = $this->session->get()['active_compain_name']; 
        
        $placedTokens = $this->tokenModel->selectPlacedTokens($this->session->get()['active_compain_id']);

        if (!empty($placedTokens)) {
    foreach ($placedTokens as &$t) {
        $src = '';
        $name = $t['token_name'] ?? '';
        if ($name !== '') {
            $tokenDir = rtrim(COMPAIN_DIR, '/') . '/' . ($_SESSION['active_compain_name'] ?? '') . '/tokens/';
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $candidate = $tokenDir . $name . '.' . $ext;
                if (is_file($candidate) && is_readable($candidate)) {
                    $mime = $ext === 'jpg' ? 'jpeg' : $ext;
                    $src = 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($candidate));
                    break;
                }
            }
        }
        $t['token_src'] = $src;
    }
    unset($t);
}

        require COMPAIN_DIR . '/' . $active_compain_mame . '/maps-view/' . $name_map . '.php';
        require_once COMPAIN_DIR . '/' . $active_compain_mame . '/chat-view/chat.php';
         
        }
    }
}