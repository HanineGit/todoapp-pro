<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

try {
    // Connexion à la base de données (XAMPP)
    $pdo = new PDO("mysql:host=localhost;dbname=todolist_db;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $user_id = 1; // Pour la démo, on utilise l'utilisateur ID 1
    
    // Requête SQL corrigée
    $query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN priority = 'high' AND status != 'completed' THEN 1 ELSE 0 END) as high_priority,
                SUM(CASE WHEN due_date < CURDATE() AND status != 'completed' THEN 1 ELSE 0 END) as overdue
              FROM tasks 
              WHERE user_id = :user_id";

    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);
    $stmt->execute();

    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // S'assurer que tous les champs sont des nombres entiers
    if ($stats) {
        foreach($stats as $key => $value) {
            $stats[$key] = (int)($value ?? 0);
        }
    } else {
        // Si aucune donnée, retourner des zéros
        $stats = [
            "total" => 0,
            "completed" => 0,
            "pending" => 0,
            "in_progress" => 0,
            "high_priority" => 0,
            "overdue" => 0
        ];
    }
    
    // Retourner les statistiques en JSON
    echo json_encode($stats);
    
} catch(PDOException $e) {
    // Erreur de base de données
    http_response_code(500);
    echo json_encode([
        "error" => "Erreur de base de données",
        "message" => $e->getMessage(),
        "code" => $e->getCode()
    ]);
} catch(Exception $e) {
    // Autre erreur
    http_response_code(500);
    echo json_encode([
        "error" => "Erreur serveur",
        "message" => $e->getMessage()
    ]);
}
?>
