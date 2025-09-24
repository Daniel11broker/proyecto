<?php
require_once 'db.php';

header('Content-Type: application/json');


$db = getDb();
$method = $_SERVER['REQUEST_METHOD'];
$entity = isset($_GET['entity']) ? $_GET['entity'] : 'users';

function getTable($entity) {
    switch ($entity) {
        case 'users': return 'users';
        case 'admins': return 'admins';
        case 'superadmins': return 'superadmins';
        case 'pagos': return 'pagos';
        default: return null;
    }
}

$table = getTable($entity);
if (!$table) {
    http_response_code(400);
    echo json_encode(['error' => 'Entidad no válida']);
    exit;
}

switch ($method) {
    case 'GET':
        // Leer todos
        if ($table === 'pagos') {
            $stmt = $db->query("SELECT * FROM pagos");
        } else {
            $stmt = $db->query("SELECT id, name, email FROM $table");
        }
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($result);
        break;
    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['action']) && $input['action'] === 'login') {
            // Login para cualquier entidad excepto pagos
            $stmt = $db->prepare("SELECT * FROM $table WHERE email = ?");
            $stmt->execute([$input['email']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user && password_verify($input['password'], $user['password'])) {
                echo json_encode(['success' => true, 'user' => ['id' => $user['id'], 'name' => $user['name'], 'email' => $user['email']]]);
            } else {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Credenciales incorrectas']);
            }
        } elseif ($table === 'pagos') {
            // Crear pago
            $stmt = $db->prepare("INSERT INTO pagos (user_id, monto, fecha) VALUES (?, ?, ?)");
            $stmt->execute([$input['user_id'], $input['monto'], $input['fecha']]);
            echo json_encode(['id' => $db->lastInsertId()]);
        } else {
            // Registro de usuario/admin/superadmin
            $stmt = $db->prepare("INSERT INTO $table (name, email, password) VALUES (?, ?, ?)");
            $hashed = password_hash($input['password'], PASSWORD_DEFAULT);
            $stmt->execute([$input['name'], $input['email'], $hashed]);
            echo json_encode(['id' => $db->lastInsertId()]);
        }
        break;
    case 'PUT':
        parse_str(file_get_contents("php://input"), $input);
        if ($table === 'pagos') {
            $stmt = $db->prepare("UPDATE pagos SET monto = ?, fecha = ? WHERE id = ?");
            $stmt->execute([$input['monto'], $input['fecha'], $input['id']]);
        } else {
            $stmt = $db->prepare("UPDATE $table SET name = ?, email = ? WHERE id = ?");
            $stmt->execute([$input['name'], $input['email'], $input['id']]);
        }
        echo json_encode(['updated' => $stmt->rowCount()]);
        break;
    case 'DELETE':
        parse_str(file_get_contents("php://input"), $input);
        $stmt = $db->prepare("DELETE FROM $table WHERE id = ?");
        $stmt->execute([$input['id']]);
        echo json_encode(['deleted' => $stmt->rowCount()]);
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}
?>
