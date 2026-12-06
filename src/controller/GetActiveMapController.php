<?php

namespace app\controller;
use app\contracts\ControllerInterface;
use app\core\Request;
use app\core\Session;

class GetActiveMapController implements ControllerInterface {
    private Request $request;
    private Session $session;

    public function __construct() {
        $this->request = new Request();
        $this->session = new Session();
    }

    public function handle(): void {
        
        if ($this->session->get()['role_id'] == 2) {

        $name_map = $this->request->getRequestGet()['name_map'];
        $active_compain_mame = $this->session->get()['active_compain_name']; 
        
        require_once COMPAIN_DIR . '/' . $active_compain_mame . '/maps-view/' . $name_map . '.php';
        require_once COMPAIN_DIR . '/' . $active_compain_mame . '/chat-view/chat.php';
         
        }
    }
}