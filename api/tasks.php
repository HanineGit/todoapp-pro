<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../classes/Task.php';

$database = new Database();
$db = $database->getConnection();
$task = new Task($db);

$method = $_SERVER['REQUEST_METHOD'];
$user_id = 1; // Pour la démo, on utilise l'utilisateur ID 1

try {
    switch($method) {
        case 'GET':
            if(isset($_GET['id'])) {
                $result = $task->getById($_GET['id'], $user_id);
                if($result) {
                    echo json_encode($result);
                } else {
                    http_response_code(404);
                    echo json_encode(["message" => "Tâche non trouvée"]);
                }
            } else {
                $filters = [];
                if(isset($_GET['status'])) $filters['status'] = $_GET['status'];
                if(isset($_GET['priority'])) $filters['priority'] = $_GET['priority'];
                if(isset($_GET['category_id'])) $filters['category_id'] = $_GET['category_id'];
                
                $result = $task->read($user_id, $filters);
                echo json_encode($result);
            }
            break;

        case 'POST':
            $data = json_decode(file_get_contents("php://input"));
            
            if(!empty($data->title)) {
                $task->user_id = $user_id;
                $task->category_id = $data->category_id ?? null;
                $task->title = $data->title;
                $task->description = $data->description ?? '';
                $task->priority = $data->priority ?? 'medium';
                $task->status = $data->status ?? 'pending';
                $task->due_date = $data->due_date ?? null;

                if($task->create()) {
                    http_response_code(201);
                    echo json_encode([
                        "message" => "Tâche créée avec succès",
                        "id" => $task->id
                    ]);
                } else {
                    http_response_code(500);
                    echo json_encode(["message" => "Erreur lors de la création"]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "Le titre est requis"]);
            }
            break;

        case 'PUT':
            $data = json_decode(file_get_contents("php://input"));
            
            if(!empty($data->id) && !empty($data->title)) {
                $task->id = $data->id;
                $task->user_id = $user_id;
                $task->category_id = $data->category_id ?? null;
                $task->title = $data->title;
                $task->description = $data->description ?? '';
                $task->priority = $data->priority ?? 'medium';
                $task->status = $data->status ?? 'pending';
                $task->due_date = $data->due_date ?? null;
                $task->completed_at = ($data->status === 'completed') ? date('Y-m-d H:i:s') : null;

                if($task->update()) {
                    echo json_encode(["message" => "Tâche mise à jour avec succès"]);
                } else {
                    http_response_code(500);
                    echo json_encode(["message" => "Erreur lors de la mise à jour"]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "ID et titre requis"]);
            }
            break;

        case 'DELETE':
            $data = json_decode(file_get_contents("php://input"));
            
            if(!empty($data->id)) {
                $task->id = $data->id;
                $task->user_id = $user_id;

                if($task->delete()) {
                    echo json_encode(["message" => "Tâche supprimée avec succès"]);
                } else {
                    http_response_code(500);
                    echo json_encode(["message" => "Erreur lors de la suppression"]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "ID requis"]);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(["message" => "Méthode non autorisée"]);
            break;
    }
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => "Erreur serveur: " . $e->getMessage()]);
}
?>
