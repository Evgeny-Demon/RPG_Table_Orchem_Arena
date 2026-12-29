<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\core\Request;
use app\core\Session;

class GetPlayerAdminPanelController implements ControllerInterface {
    public function __construct() {
        $this->request = new Request();
        $this->session = new Session();
    }

    private Request $request;
    private Session $session;

    public function handle(): void {
        require_once dirname(__DIR__) . '/view/player-admin.php';
    }
}