<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../classes/Category.php';

$database = new Database();
$db = $database->getConnection();
$category = new Category($db);

$method = $_SERVER['REQUEST_METHOD'];
$user_id = 1; // Pour la démo, on utilise l'utilisateur ID 1

try {
    switch($method) {
        case 'GET':
            $result = $category->read($user_id);
            echo json_encode($result);
            break;

        case 'POST':
            $data = json_decode(file_get_contents("php://input"));
            
            if(!empty($data->name)) {
                $category->user_id = $user_id;
                $category->name = $data->name;
                $category->color = $data->color ?? '#8B7355';

                if($category->create()) {
                    http_response_code(201);
                    echo json_encode([
                        "message" => "Catégorie créée avec succès",
                        "id" => $category->id
                    ]);
                } else {
                    http_response_code(500);
                    echo json_encode(["message" => "Erreur lors de la création"]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "Le nom est requis"]);
            }
            break;

        case 'PUT':
            $data = json_decode(file_get_contents("php://input"));
            
            if(!empty($data->id) && !empty($data->name)) {
                $category->id = $data->id;
                $category->user_id = $user_id;
                $category->name = $data->name;
                $category->color = $data->color ?? '#8B7355';

                if($category->update()) {
                    echo json_encode(["message" => "Catégorie mise à jour avec succès"]);
                } else {
                    http_response_code(500);
                    echo json_encode(["message" => "Erreur lors de la mise à jour"]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "ID et nom requis"]);
            }
            break;

        case 'DELETE':
            $data = json_decode(file_get_contents("php://input"));
            
            if(!empty($data->id)) {
                $category->id = $data->id;
                $category->user_id = $user_id;

                if($category->delete()) {
                    echo json_encode(["message" => "Catégorie supprimée avec succès"]);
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
