<?php

namespace app\model;

use app\core\Request;
use app\core\Database;

class TokenModel {

    private Request $request;
    private object $db;
    private object $centrifugo;

    public function __construct() {
        $this->request = new Request();
        $this->db = new Database()->connectDataBase();

        $this->centrifugo = new \phpcent\Client("http://orchem-centrifugo:8000/api");
        $this->centrifugo->setApiKey("orchem_dev_api_key");
    }

    public function createToken($active_compain_ID, $active_compain_name, $master_ID): void {
        //проверяем -- если имя уже существует в БД в активной компании, то база выкинет ошибку, которую мы перехватим
        try {
        $this->setTokenToDB($active_compain_ID, $master_ID);
        $this->setFile($active_compain_name);

        } catch (\PDOException $e) {
            if ($e->getCode() === '23505') {
            echo 'Такой токен уже существует';
            return;
            }

            throw $e;
        }
        
    }

    private function setTokenToDB($active_compain_ID, $master_ID): void {
        $token_name = $this->request->getRequestKey('name');
        $master_comment = $this->request->getRequestKey('master-comment');
        $size = $this->request->getRequestKey('size');
        $sql = "INSERT INTO table_arena.tokens (game_id, token_root_id, token_name, master_comment, size) VALUES (:game_id, :token_root_id, :token_name, :master_comment, :size)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':game_id' => $active_compain_ID, ':token_root_id' => $master_ID, ':token_name' => $token_name, ':master_comment' => $master_comment, ':size' => $size]);
    }

    private function setFile($active_compain_name) : void {
    
        if (!isset($_FILES['file'])) {
            return;
        }
        if ($_FILES['file']['size'] > \MAX_FILE_SIZE) {
            echo "слишком большой файл";
            return;
        }
        if (!in_array($_FILES['file']['type'], \ALLOWED_FILE_TYPES)) {
            echo "неверный тип файла";
            return;
        }

        $fileName = $_POST['name'] . '.' . pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
        $path = \COMPAIN_DIR . '/' . $active_compain_name . '/tokens/' . $fileName;

        $tmp_name = $_FILES['file']['tmp_name'];
        move_uploaded_file($tmp_name, $path);
    }

    public function deleteToken($token_name, $token_id, $active_compain_name): void {
        foreach(ALLOWED_FILE_TYPES as $type) {
            $needType = str_replace('image/', '', $type);
            if(is_file($pathImg = COMPAIN_DIR . '/' . $active_compain_name . '/tokens/' . $token_name . '.' . $needType)) {
                unlink($pathImg);
                break;
            }
        }
        $this->deleteTokenFromDB($token_id);
    }

    private function deleteTokenFromDB($token_id): void {
        $sql = 'DELETE FROM table_arena.tokens WHERE token_id = :token_id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':token_id' => $token_id]);

    }

    public function selectTokenFromDB($active_compain_ID) : array {
        $sql = "select token_id, token_name, token_root_id, master_comment, size from table_arena.tokens
        where game_id = :game_id order by 1 asc";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':game_id' => (int)$active_compain_ID]);
        $array_token = $stmt->fetchAll();
        return $array_token;

    }

    public function moveToken($token_id, $x, $y, $active_compain_ID) : void {
        $this->setCoordinatsToken($token_id, $x, $y);
        $newCoordinats = $this->getCoordinatsToken($token_id);
        $newCoordinats['event_type'] = $this->request->getRequestKey('event_type');
        $newCoordinats['map_file']   = $this->request->getRequestKey('map_file');
        $row = $this->sendWS($newCoordinats, $active_compain_ID);
        $this->sendJsonResponse();

    }

    private function setCoordinatsToken($token_id, $x, $y) : void {
        $sql = 'UPDATE table_arena.tokens SET token_cordinats_x = :x, 
        token_cordinats_y = :y where token_id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':x' => (int)$x, ':y' => (int)$y, ':id' => (int)$token_id]);
    }

    public function getCoordinatsToken($token_id) : array { 
        $sql = 'SELECT token_id, token_cordinats_x, token_cordinats_y
        from table_arena.tokens where token_id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => (int)$token_id]);
        return $array = $stmt->fetch();
    }

    public function sendWS(array $row, $active_compain_ID): void {
    $this->centrifugo->publish((string)$active_compain_ID, $row);
    }
    

    public function sendJsonResponse() : void {
        header('Content-type: application/json; charset=utf-8');
        echo json_encode(['status' => 'ok']);
    }
    
    public function selectPlacedTokens($gameId): array {
    $sql = "SELECT token_id, token_name, token_cordinats_x, token_cordinats_y 
            FROM table_arena.tokens 
            WHERE game_id = :game_id 
              AND token_cordinats_x IS NOT NULL 
              AND token_cordinats_y IS NOT NULL
            ORDER BY token_id ASC";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':game_id' => (int)$gameId]);
    return $stmt->fetchAll(\PDO::FETCH_ASSOC);
}

    public function setComment($token_id, $comment) {
    $sql = 'update table_arena.tokens set master_comment = :comment where token_id = :id';
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':comment' => $comment, ':id' => $token_id]);
    return $stmt;
}

}
