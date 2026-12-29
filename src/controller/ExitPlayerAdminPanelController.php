<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\core\Session;
use app\core\Request;
use app\model\MapModel;
use app\model\TokenModel;

class ExitPlayerAdminPanelController implements ControllerInterface {
    private Session $session;
    private Request $request;
    private MapModel $model;
    private TokenModel $tokenModel;

    public function __construct() {
        $this->request = new Request();
        $this->session = new Session();
        $this->model = new MapModel();
        $this->tokenModel = new TokenModel();
    }

    public function handle(): void {
        $active_compain_name = $this->session->get()['active_compain_name'];
        $active_map = $this->model->getActiveMapNameFromDb($active_compain_name);
        
        if($active_map != null) {
            $path = $active_compain_name . '/maps-view/' . $active_map . '.php';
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

        } else {
            $path = $active_compain_name . '/player-panel-view/player.php';
        }
        require_once COMPAIN_DIR . '/' . $path;
        require_once COMPAIN_DIR . '/' . $active_compain_name . '/chat-view/chat.php';
    }
}