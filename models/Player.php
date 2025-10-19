<?php
require_once __DIR__ . '/../config/database.php';

class Player {
    private $conn;
    private $table_name = "players";

    public $id;
    public $game_id;
    public $name;
    public $position;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function joinGame() {
        $this->position = $this->getNextPosition();

        $query = "INSERT INTO " . $this->table_name . "
                 SET game_id=:game_id, name=:name, position=:position";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":game_id", $this->game_id);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":position", $this->position);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return $this->id;
        }

        return false;
    }

    public function getByGameId($game_id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE game_id = :game_id ORDER BY position";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':game_id', $game_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getScoreRecorder($game_id, $player_position) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE game_id = :game_id ORDER BY position";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':game_id', $game_id);
        $stmt->execute();

        $players = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total_players = count($players);

        if ($total_players == 0) return null;

        // Trova l'indice del giocatore corrente nell'array
        $current_index = -1;
        foreach ($players as $index => $player) {
            if ($player['position'] == $player_position) {
                $current_index = $index;
                break;
            }
        }

        if ($current_index == -1) return $players[0];

        // Ogni giocatore segna il punteggio del giocatore SUCCESSIVO
        // Il prossimo giocatore nell'array (con wrap-around circolare)
        $recorder_index = ($current_index + 1) % $total_players;

        return $players[$recorder_index];
    }

    private function getNextPosition() {
        $query = "SELECT MAX(position) as max_pos FROM " . $this->table_name . " WHERE game_id = :game_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':game_id', $this->game_id);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return ($result['max_pos'] ?? 0) + 1;
    }
}
?>