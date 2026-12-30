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

        $fileName = $this->request->getRequestKey('name') . '.' . pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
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
        $sql = "select token_id, token_name, token_root_id, master_comment, visibility, size from table_arena.tokens
        where game_id = :game_id order by 1 desc";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':game_id' => (int)$active_compain_ID]);
        $array_token = $stmt->fetchAll();
        return $array_token;

    }

    public function moveToken($token_id, $x, $y, $active_compain_ID) : void {
        $this->setCoordinatsToken($token_id, $x, $y);
        $newCoordinats = $this->getCoordinatsToken($token_id);
        $newCoordinats['event_type'] = $this->request->getRequestKey('event_type');
        $newCoordinats['map_file'] = $this->request->getRequestKey('map_file');
        $newCoordinats['visibility'] = $this->selectVisibility($token_id);
        /*if($this->selectVisibility($token_id) || $x === (int)-1 && $y === (int)-1) { */
        $row = $this->sendWS($newCoordinats, $active_compain_ID);
        $this->sendJsonResponse();
        /*}*/
    }

    private function setCoordinatsToken($token_id, $x, $y) : void {
        $sql = 'UPDATE table_arena.tokens SET token_cordinats_x = :x, 
        token_cordinats_y = :y where token_id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':x' => (int)$x, ':y' => (int)$y, ':id' => (int)$token_id]);
    }

    public function getCoordinatsToken($token_id) : array { 
        $sql = 'SELECT token_id, token_cordinats_x, token_cordinats_y, game_id, size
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
    $sql = "SELECT token_id, token_name, token_cordinats_x, token_cordinats_y, visibility, size 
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

    public function switchVisibilityToken($token_id): bool {
        $visibility = $this->selectVisibility($token_id);
        $setVis = true;
        if($visibility) {
            $setVis = false;
        }
        $sql = 'UPDATE table_arena.tokens SET visibility = :vis WHERE token_id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':vis', $setVis, \PDO::PARAM_BOOL);
        $stmt->bindValue(':id', $token_id, \PDO::PARAM_STR);
        $stmt->execute();
        return $setVis;
    }

    public function sendVisibilityWs(bool $vis, $token_id, $src) : void {
        $token = $this->getCoordinatsToken($token_id);
                if(isset($token['token_cordinats_x'], $token['token_cordinats_y']) && $token['token_cordinats_x'] !== null && $token['token_cordinats_y'] !== null) {

            $event = [
            'token_id'          => (int)$token['token_id'],
            'token_cordinats_x' => (int)$token['token_cordinats_x'],
            'token_cordinats_y' => (int)$token['token_cordinats_y'],
            'event_type'        => 'move',
            'visibility'        => $vis,
            'size'              => $token['size']
        ];

        if (!empty($src)) {
            $event['token_src'] = $src;
        }

        $this->sendWS($event, $token['game_id']);
    }

    $this->sendJsonResponse();
    }

    private function selectVisibility($token_id) : bool {
        $sql = 'SELECT visibility FROM table_arena.tokens WHERE token_id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $token_id]);
        $visibility = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $visibility['visibility'];
    }

    public function giveTokenPlayer($player_id, $token_id) : void {
        $sql = 'update table_arena.tokens set token_root_id = :player_id where token_id = :token_id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':player_id' => $player_id, ':token_id' => $token_id]);
    }

    public function getRootTokenId($token_id) : int {
        $sql = 'select token_root_id from table_arena.tokens where token_id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $token_id]);
        $root_id = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $root_id['token_root_id'];
    }


}
