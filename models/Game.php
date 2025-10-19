<?php
require_once __DIR__ . '/../config/database.php';

class Game {
    private $conn;
    private $table_name = "games";

    public $id;
    public $name;
    public $holes;
    public $status;
    public $course_id;
    public $course_name;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create() {
        $this->id = $this->generateUniqueId();

        $query = "INSERT INTO " . $this->table_name . "
                 SET id=:id, name=:name, holes=:holes, course_id=:course_id, course_name=:course_name, status='waiting'";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":holes", $this->holes);
        $stmt->bindParam(":course_id", $this->course_id);
        $stmt->bindParam(":course_name", $this->course_name);

        if($stmt->execute()) {
            return $this->id;
        }

        return false;
    }

    public function getById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateStatus($id, $status) {
        $query = "UPDATE " . $this->table_name . " SET status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    private function generateUniqueId() {
        return substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 6);
    }
}
?>