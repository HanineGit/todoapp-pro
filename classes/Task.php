<?php
class Task {
    private $conn;
    private $table_name = "tasks";

    public $id;
    public $user_id;
    public $category_id;
    public $title;
    public $description;
    public $priority;
    public $status;
    public $due_date;
    public $completed_at;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  (user_id, category_id, title, description, priority, status, due_date) 
                  VALUES (:user_id, :category_id, :title, :description, :priority, :status, :due_date)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":category_id", $this->category_id);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":priority", $this->priority);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":due_date", $this->due_date);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function read($user_id, $filters = []) {
        $query = "SELECT t.*, c.name as category_name, c.color as category_color 
                  FROM " . $this->table_name . " t 
                  LEFT JOIN categories c ON t.category_id = c.id 
                  WHERE t.user_id = :user_id";

        if (!empty($filters['status'])) {
            $query .= " AND t.status = :status";
        }
        if (!empty($filters['priority'])) {
            $query .= " AND t.priority = :priority";
        }
        if (!empty($filters['category_id'])) {
            $query .= " AND t.category_id = :category_id";
        }

        $query .= " ORDER BY 
                    CASE t.priority 
                        WHEN 'high' THEN 1 
                        WHEN 'medium' THEN 2 
                        WHEN 'low' THEN 3 
                    END,
                    t.due_date ASC,
                    t.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);

        if (!empty($filters['status'])) {
            $stmt->bindParam(":status", $filters['status']);
        }
        if (!empty($filters['priority'])) {
            $stmt->bindParam(":priority", $filters['priority']);
        }
        if (!empty($filters['category_id'])) {
            $stmt->bindParam(":category_id", $filters['category_id']);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET category_id = :category_id, title = :title, description = :description, 
                      priority = :priority, status = :status, due_date = :due_date,
                      completed_at = :completed_at
                  WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":category_id", $this->category_id);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":priority", $this->priority);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":due_date", $this->due_date);
        $stmt->bindParam(":completed_at", $this->completed_at);

        return $stmt->execute();
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);
        return $stmt->execute();
    }

    public function getById($id, $user_id) {
        $query = "SELECT t.*, c.name as category_name, c.color as category_color 
                  FROM " . $this->table_name . " t 
                  LEFT JOIN categories c ON t.category_id = c.id 
                  WHERE t.id = :id AND t.user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();

        return $stmt->fetch();
    }

    public function getStats($user_id) {
        $query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN priority = 'high' AND status != 'completed' THEN 1 ELSE 0 END) as high_priority,
                    SUM(CASE WHEN due_date < CURDATE() AND status != 'completed' THEN 1 ELSE 0 END) as overdue
                  FROM " . $this->table_name . " 
                  WHERE user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();

        return $stmt->fetch();
    }
}
?>
