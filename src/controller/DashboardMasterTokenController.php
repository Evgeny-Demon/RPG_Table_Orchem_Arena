<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\core\Request;
use app\core\Session;
use app\model\TokenModel;
use app\model\PlayerPersonModel;

class DashboardMasterTokenController implements ControllerInterface {
    
    private Request $request;
    private Session $session;
    private TokenModel $model;
    private PlayerPersonModel $playerPersonModel;

    public function __construct() {
        $this->request = new Request();
        $this->session = new Session();
        $this->model = new TokenModel();
        $this->playerPersonModel = new PlayerPersonModel();
    }

    public function handle(): void {
        $player_id = (int)$this->request->getRequestKey('player_id');
        $token_id = (int)$this->request->getRequestKey('token_id');
        $this->model->giveTokenPlayer($player_id, $token_id);
        
        $active_compain_id = $this->session->get()['active_compain_id'];
        $active_compain_name = $this->session->get()['active_compain_name'];
        $array_tokens = $this->model->selectTokenFromDB($active_compain_id);
        $array_players = $this->playerPersonModel->getAllPlayersPersonFromDb($active_compain_id);
        var_dump( $array_players);

        require_once COMPAIN_DIR . '/' . $this->session->get()['active_compain_name'] . '/token-view/token-admin.php';
        require_once dirname(__DIR__) . '/view/tokenList.php';
         
    }
}