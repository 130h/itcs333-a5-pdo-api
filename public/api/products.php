<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter – implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;
// decode data from string to become a json object (Chapter 4.3)
$input = json_decode(file_get_contents('php://input'), true);

// Server-side validation (Chapter 4.1 cheat sheet: isset, is_numeric, strlen)
function validate($input)
{
    $errors = [];

    if (!isset($input['name']) || !is_string($input['name'])
        || strlen(trim($input['name'])) < 1 || strlen(trim($input['name'])) > 100) {
        $errors['name'] = 'required, 1-100 chars';
    }

    if (!isset($input['price']) || !is_numeric($input['price']) || $input['price'] < 0) {
        $errors['price'] = 'required, number >= 0';
    }

    if (isset($input['stock'])
        && (!is_numeric($input['stock']) || $input['stock'] < 0 || (int)$input['stock'] != $input['stock'])) {
        $errors['stock'] = 'optional integer >= 0';
    }

    return $errors;
}

// Fetch one product (prepared statement, like show.php in Chapter 4.2)
function getProduct($pdo, $id)
{
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

try {
    // An id that is not a positive whole number can never exist -> 404
    if ($id !== null && (!is_numeric($id) || $id < 1 || (int)$id != $id)) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    switch ($method) {

        case 'GET':
            if ($id !== null) {
                $row = getProduct($pdo, $id);
                if ($row) {
                    echo json_encode($row);
                } else {
                    http_response_code(404);
                    echo json_encode(['error' => 'not found']);
                }
            } else {
                $stmt = $pdo->prepare("SELECT * FROM products ORDER BY id");
                $stmt->execute();
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            }
            break;

        case 'POST':
            $errors = validate($input);
            if (count($errors) > 0) {
                http_response_code(422);
                echo json_encode(['error' => 'validation', 'fields' => $errors]);
                break;
            }
            $stock = isset($input['stock']) ? (int)$input['stock'] : 0;
            $stmt = $pdo->prepare("INSERT INTO products (name, price, stock) VALUES (?, ?, ?)");
            $stmt->execute([trim($input['name']), $input['price'], $stock]);
            //to get the last inserted item
            $newId = $pdo->lastInsertId();
            http_response_code(201);
            echo json_encode(getProduct($pdo, $newId));
            break;

        case 'PUT':
            if ($id === null || !getProduct($pdo, $id)) {
                http_response_code(404);
                echo json_encode(['error' => 'not found']);
                break;
            }
            $errors = validate($input);
            if (count($errors) > 0) {
                http_response_code(422);
                echo json_encode(['error' => 'validation', 'fields' => $errors]);
                break;
            }
            $stock = isset($input['stock']) ? (int)$input['stock'] : 0;
            $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?");
            $stmt->execute([trim($input['name']), $input['price'], $stock, $id]);
            echo json_encode(getProduct($pdo, $id));
            break;

        case 'DELETE':
            if ($id === null || !getProduct($pdo, $id)) {
                http_response_code(404);
                echo json_encode(['error' => 'not found']);
                break;
            }
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['deleted' => true]);
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'server error']);
}
