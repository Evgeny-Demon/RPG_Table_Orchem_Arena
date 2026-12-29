<?php

namespace app\controller;


use app\core\Session;
use app\core\Request;

//POST
use app\controller\RegisterController;
use app\controller\AuthenticationController;
use app\controller\CompainCreateController;
use app\controller\CompainDelController;
use app\controller\DeleteMapController;
use app\controller\ChangeActiveMapController;
use app\controller\CreateTokenController;
use app\controller\DeleteTokenController;
use app\controller\SaveTokenStateController;
use app\controller\EditCommentTokenController;
use app\controller\DelTokenFromMapController;
use app\controller\CreatePlayerPersonController;
use app\controller\GiveTokenToPlayerController;

//контролллер для аджакс запросов чата
use app\controller\ChatController;

//GET
use app\controller\DashboardMasterCompainController;
use app\controller\CreateMapController;
use app\controller\LogoutCompainController;
use app\controller\GetMapController;
use app\controller\ExitToDashboardMasterController;
use app\controller\GetCompainTokenController;
use app\controller\DashboardPlayerCompainController;
use app\controller\GetActiveMapController;
use app\controller\DashboardMasterTokenController;
use app\controller\GetTokensForGameController;
use app\controller\GetPlayerAdminPanelController;
use app\controller\ExitPlayerAdminPanelController;



class Router {

    public function __construct() {

        $this->request = new Request();
        $this->requestID = [
        'POST' => [
            'register' => RegisterController::class,
            'login' => AuthenticationController::class,
            'createcompain' => CompainCreateController::class, //создание компании
            'delcompain' => CompainDelController::class, //удаление компании
            'create-map' => CreateMapController::class, //создание карты
            'delete-map' => DeleteMapController::class, //удалление 
            'write-chat' => ChatController::class, //обработка ajax запроса с фронтенда
            'get-history-chat' => ChatController::class, //аджакс запрос на поднятие истории чата
            'change_active_map' => ChangeActiveMapController::class, //НАЧАЛО ЦЕПОЧКИ -- приводит к переключению карты у игроков
            'create-token' => CreateTokenController::class,
            'delete-token' => DeleteTokenController::class,
            'save-token-state' => SaveTokenStateController::class,
            'edit-comment-token' => EditCommentTokenController::class,
            'del-token-from-map' => DelTokenFromMapController::class,
            'switch-visibility-token' => SwitchVisibilityTokenController::class,
            'create-player-person' => CreatePlayerPersonController::class,
            'give-token-to-player' => GiveTokenToPlayerController::class
        ],
        'GET' => [
            '/exit' => LogoutController::class,
            '/exit-compain' => LogoutCompainController::class,
            '/company/'=> DashboardMasterCompainController::class, //переход в админку мастера
            '/company-connect/' => DashboardPlayerCompainController::class, //переход на страницу ожидания компании игрока
            '/map-image' => GetMapController::class, //вспомогательный процесс контроллера для получения фоновой картинки для карты боя
            '/get-map' => GetMapController::class, //переход на карту боя
            '/exit-to-dashboard-master-compain' => ExitToDashboardMasterController::class,
             '/get-active-token' => GetCompainTokenController::class, //копирование токена компании мастером из сессии для рассылки игрокам и авторизации в компании
             '/connect_player_code' => ConnectPlayerController::class, //подключение игрока по токену компании
             '/get-active-map/' => GetActiveMapController::class, //ЭТОТ КОНТРОЛЛЕР СРАБАТЫВАЕТ ПОСЛЕ ТОГО КАК ПУБЛИКУЕТСЯ СОБЫТИЕ О СМЕНЕ КАРТЫ В БД => НАЧАЛО ЦЕПОЧКИ В ChangeActiveMapController
             '/admin-dashboard-create-token' => DashboardMasterTokenController::class,
             '/get-tokens-for-game' => GetTokensForGameController::class,
             '/get-player-admin' => GetPlayerAdminPanelController::class,
             '/exit-player-admin' => ExitPlayerAdminPanelController::class
        ]
    ];
    }
    private array $getRequestID;
    private object $request; 
    private array $requestID;
    private object $session;
    

    public function route():void {

        if ($this->request->isPost()) {
            foreach($this->requestID['POST'] as $key => $value) {
                if($key === $this->request->getRequestKey('action_id')) {
                    $controller = new $value ();
                    $controller->handle();
                    break;
                }   
            }
            return;
        }

        // Если зашли на главную и это ОБЫЧНЫЙ просмотр (не отправка формы)
               if ($this->request->isGet()) {
    // Сначала проверяем AJAX-запросы по action_id
    $actionId = $this->request->getRequestKey('action_id');
    if ($actionId !== null && isset($this->requestID['GET'][$actionId])) {
        $controller = new $this->requestID['GET'][$actionId]();
        $controller->handle();
        return;
    }

    // Затем — обычные маршруты по пути
    $key = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    
    if (!isset($this->requestID['GET'][$key])) {
        return;
    }

    $controller = new $this->requestID['GET'][$key]();
    $this->request->getPath();
    $controller->handle();
}
    }
}