<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

$rawBody = file_get_contents('php://input');
$body = ($rawBody !== false && trim($rawBody) !== '') ? (json_decode($rawBody, true) ?? []) : [];
if (!is_array($body)) {
    $body = [];
}

$validate = function (array $input): array {
    $errors = [];

    $name = $input['name'] ?? null;
    $trimmedName = is_string($name) ? trim($name) : '';
    $len = function_exists('mb_strlen') ? mb_strlen($trimmedName, 'UTF-8') : strlen($trimmedName);
    if (!is_string($name) || $len < 1 || $len > 100) {
        $errors['name'] = 'required, 1-100 chars';
    }

    $price = $input['price'] ?? null;
    if ($price === null || is_bool($price) || !is_numeric($price) || (float) $price < 0) {
        $errors['price'] = 'required, number >= 0';
    }

    $stock = 0;
    if (array_key_exists('stock', $input) && $input['stock'] !== null) {
        $rawStock = $input['stock'];
        $isInt = is_int($rawStock) || (is_string($rawStock) && preg_match('/^-?\d+$/', trim($rawStock)) === 1);
        if (is_bool($rawStock) || !$isInt || (int) $rawStock < 0) {
            $errors['stock'] = 'optional int >= 0';
        } else {
            $stock = (int) $rawStock;
        }
    }

    return [
        $errors,
        [
            'name' => $trimmedName,
            'price' => is_numeric($price) ? (float) $price : 0.0,
            'stock' => $stock,
        ],
    ];
};

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $rawId = (string) $_GET['id'];
        if (preg_match('/^\d+$/', $rawId) !== 1 || (int) $rawId <= 0) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
            exit;
        }

        $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ?');
        $stmt->execute([(int) $rawId]);
        $row = $stmt->fetch();

        if (!$row) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
            exit;
        }

        http_response_code(200);
        echo json_encode($row);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products ORDER BY id ASC');
    $stmt->execute();
    http_response_code(200);
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($method === 'POST') {
    [$errors, $data] = $validate($body);
    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode(['error' => 'validation', 'fields' => $errors]);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO products (name, price, stock) VALUES (?, ?, ?)');
    $stmt->execute([$data['name'], $data['price'], $data['stock']]);
    $newId = (int) $pdo->lastInsertId();

    $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ?');
    $stmt->execute([$newId]);
    $created = $stmt->fetch();

    http_response_code(201);
    echo json_encode($created ?: ['id' => $newId] + $data);
    exit;
}

if ($method === 'PUT') {
    $rawId = isset($_GET['id']) ? (string) $_GET['id'] : '';
    if (preg_match('/^\d+$/', $rawId) !== 1 || (int) $rawId <= 0) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }
    $id = (int) $rawId;

    $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ?');
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    [$errors, $data] = $validate($body);
    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode(['error' => 'validation', 'fields' => $errors]);
        exit;
    }

    $stmt = $pdo->prepare('UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?');
    $stmt->execute([$data['name'], $data['price'], $data['stock'], $id]);

    $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $updated = $stmt->fetch();

    http_response_code(200);
    echo json_encode($updated);
    exit;
}

if ($method === 'DELETE') {
    $rawId = isset($_GET['id']) ? (string) $_GET['id'] : '';
    if (preg_match('/^\d+$/', $rawId) !== 1 || (int) $rawId <= 0) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }
    $id = (int) $rawId;

    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    http_response_code(200);
    echo json_encode(['deleted' => true]);
    exit;
}

// TODO: implement GET (list + ?id=), POST, PUT ?id=, DELETE ?id=
// Return the correct HTTP status codes and JSON per the contract.

http_response_code(501);
echo json_encode(['error' => 'not implemented']);
