<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\core\Request;
use app\core\Session;

class DashboardMasterTokenController implements ControllerInterface {
    
    private Request $request;
    private Session $session;

    public function __construct() {
        $this->request = new Request();
        $this->session = new Session();
    }

    public function handle(): void {
        require_once COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/token-view/token-admin.php';
         
    }
}