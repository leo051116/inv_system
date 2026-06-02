<?php
// JSON API for map categories: list, add, delete.
require __DIR__ . '/db.php';
header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? 'list';

try {
    switch ($action) {
        case 'list':
            $rows = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
            echo json_encode(['success' => true, 'categories' => $rows]);
            break;

        case 'add':
            $name = trim($_POST['name'] ?? '');
            if ($name === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Category name is required.']);
                break;
            }
            // Prevent duplicates (case-insensitive)
            $check = $pdo->prepare('SELECT id FROM categories WHERE name = ? LIMIT 1');
            $check->execute([$name]);
            if ($check->fetch()) {
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => 'Category already exists.']);
                break;
            }
            $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
            $stmt->execute([$name]);
            $id = (int) $pdo->lastInsertId();
            echo json_encode(['success' => true, 'category' => ['id' => $id, 'name' => $name]]);
            break;

        case 'delete':
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid category id.']);
                break;
            }
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'deleted' => $id]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Unknown action.']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
