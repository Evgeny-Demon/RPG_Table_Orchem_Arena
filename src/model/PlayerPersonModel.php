<?php

namespace app\model;

use app\core\Database;
use app\core\Request;

class PlayerPersonModel {
    private \PDO $db;
    private Request $request;

    public function __construct() {
        $this->db = new Database()->connectDataBase();
        $this->request = new Request();
    }

    public function setPerson($active_compain_name, $active_compain_id, $name, $player_id) {
        $this->setFile($active_compain_name);
        $this->setPersonInDb($active_compain_id, $name, $player_id);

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
        $path = \COMPAIN_DIR . '/' . $active_compain_name . '/' . 'player-persons/' . $fileName;
        $tmp_name = $_FILES['file']['tmp_name'];
        move_uploaded_file($tmp_name, $path);
    }

    private function setPersonInDb($active_compain_id, $name, $player_id) {
        $sql = 'update table_arena.players_rights 
        set person_name = :name where game_id = :id and player_id = :player_id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $active_compain_id, ':name' => $name, ':player_id' => $player_id]);
        var_dump($stmt->rowCount()); // сколько строк обновлено
    }

    public function getAllPlayersPersonFromDb($game_id) : array {
        $sql = 'SELECT player_id, player_login, person_name, token_move 
        FROM table_arena.players_rights WHERE game_id = :game_id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':game_id' => $game_id]);
        $array_players = $stmt->fetchAll();
        return $array_players;
    }



}