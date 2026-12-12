<?php

namespace app\model;

use app\core\Request;
use app\core\Database;

class TokenModel {

    private Request $request;
    private object $db;

    public function __construct() {
        $this->request = new Request();
        $this->db = new Database()->connectDataBase();
    }

    /*$_FILES['file']['name'];     // Имя файла
$_FILES['file']['type'];     // MIME-тип (заявленный браузером)
$_FILES['file']['tmp_name']; // Временный путь к файлу
$_FILES['file']['error'];    // Код ошибки загрузки
$_FILES['file']['size'];    // Размер в байтах*/

/*$_POST['action_id']; // "create-token"
$_POST['MAX_FILE_SIZE']; // "2000000"
$_POST['name']; // Имя персонажа
$_POST['HP']; // Количество здоровья
$_POST['size']; // "small" или "big"
// */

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
        $HP_score = $this->request->getRequestKey('HP');
        $size = $this->request->getRequestKey('size');
        $sql = "INSERT INTO table_arena.tokens (game_id, token_root_id, token_name, hp, size) VALUES (:game_id, :token_root_id, :token_name, :hp, :size)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':game_id' => $active_compain_ID, ':token_root_id' => $master_ID, ':token_name' => $token_name, ':hp' => $HP_score, ':size' => $size]);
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
        $sql = "select token_id, token_name, token_root_id, hp, size from table_arena.tokens
        where game_id = :game_id order by 1 asc";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':game_id' => (int)$active_compain_ID]);
        $array_token = $stmt->fetchAll();
        return $array_token;

    }
}
