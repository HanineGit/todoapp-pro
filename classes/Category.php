<?php
class Category {
    private $conn;
    private $table_name = "categories";

    public $id;
    public $user_id;
    public $name;
    public $color;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " (user_id, name, color) VALUES (:user_id, :name, :color)";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":color", $this->color);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function read($user_id) {
        $query = "SELECT c.*, COUNT(t.id) as task_count 
                  FROM " . $this->table_name . " c 
                  LEFT JOIN tasks t ON c.id = t.category_id AND t.status != 'completed'
                  WHERE c.user_id = :user_id 
                  GROUP BY c.id 
                  ORDER BY c.name";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function update() {
        $query = "UPDATE " . $this->table_name . " SET name = :name, color = :color WHERE id = :id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":color", $this->color);

        return $stmt->execute();
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);
        return $stmt->execute();
    }
}
?>
