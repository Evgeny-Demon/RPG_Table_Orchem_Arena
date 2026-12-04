<?php

namespace app\controller;
use app\contracts\ControllerInterface;

use app\core\Request;
use app\core\Session;
use app\model\MapModel;


class ChangeActiveMapController implements ControllerInterface {
    private Request $request;
    private Session $session;
    private MapModel $model;

    public function __construct() {
        $this->request = new Request();
        $this->session = new Session();
        $this->model = new MapModel();
        
    }

    public function handle(): void {
        $this->model->setActiveMapNameInDB();
    }
}