<?php
require_once __DIR__ . '/../config/database.php';

class Score {
    private $conn;
    private $table_name = "scores";

    public $id;
    public $game_id;
    public $player_id;
    public $hole_number;
    public $strokes;
    public $is_completed;
    public $recorded_by;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function updateStrokes() {
        $query = "INSERT INTO " . $this->table_name . "
                 (game_id, player_id, hole_number, strokes, recorded_by)
                 VALUES (:game_id, :player_id, :hole_number, :strokes, :recorded_by)
                 ON DUPLICATE KEY UPDATE
                 strokes = :strokes, recorded_by = :recorded_by";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":game_id", $this->game_id);
        $stmt->bindParam(":player_id", $this->player_id);
        $stmt->bindParam(":hole_number", $this->hole_number);
        $stmt->bindParam(":strokes", $this->strokes);
        $stmt->bindParam(":recorded_by", $this->recorded_by);

        return $stmt->execute();
    }

    public function completeHole() {
        $query = "UPDATE " . $this->table_name . "
                 SET is_completed = 1
                 WHERE game_id = :game_id AND player_id = :player_id AND hole_number = :hole_number";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":game_id", $this->game_id);
        $stmt->bindParam(":player_id", $this->player_id);
        $stmt->bindParam(":hole_number", $this->hole_number);

        return $stmt->execute();
    }

    public function getByGameId($game_id) {
        $query = "SELECT s.*, p.name as player_name, p.position as player_position
                 FROM " . $this->table_name . " s
                 JOIN players p ON s.player_id = p.id
                 WHERE s.game_id = :game_id
                 ORDER BY s.hole_number, p.position";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':game_id', $game_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getScorecard($game_id) {
        $query = "SELECT p.id, p.name, p.position,
                 COALESCE(SUM(s.strokes), 0) as total_strokes,
                 COUNT(CASE WHEN s.is_completed = 1 THEN 1 END) as completed_holes
                 FROM players p
                 LEFT JOIN " . $this->table_name . " s ON p.id = s.player_id AND s.game_id = :game_id
                 WHERE p.game_id = :game_id
                 GROUP BY p.id, p.name, p.position
                 ORDER BY p.position";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':game_id', $game_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPlayerScore($game_id, $player_id, $hole_number) {
        $query = "SELECT * FROM " . $this->table_name . "
                 WHERE game_id = :game_id AND player_id = :player_id AND hole_number = :hole_number";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':game_id', $game_id);
        $stmt->bindParam(':player_id', $player_id);
        $stmt->bindParam(':hole_number', $hole_number);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>