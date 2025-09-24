<?php
header("Content-Type: application/json");
require 'database.php';

$method = $_SERVER['REQUEST_METHOD'];
$path = $_GET['action'] ?? '';

if ($path === 'tasks') {
    if ($method === 'GET') {
        // Get all tasks
        $stmt = $pdo->query("SELECT * FROM tasks ORDER BY created_at DESC");
        $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($tasks);
    } elseif ($method === 'POST') {
        // Add a new task
        $input = json_decode(file_get_contents('php://input'), true);
        $title = trim($input['title'] ?? '');

        if (!$title) {
            http_response_code(400);
            echo json_encode(['error' => 'Task title is required']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO tasks (title) VALUES (?)");
        if ($stmt->execute([$title])) {
            $id = $pdo->lastInsertId();
            echo json_encode(['id' => $id, 'title' => $title, 'completed' => false]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to add task']);
        }
    }
} elseif ($path === 'task') {
    $id = $_GET['id'] ?? null;
    if (!$id || !is_numeric($id)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid task ID']);
        exit;
    }

    if ($method === 'PUT') {
        // Update task (toggle completed)
        $input = json_decode(file_get_contents('php://input'), true);
        $completed = !empty($input['completed']) ? 1 : 0;

        $stmt = $pdo->prepare("UPDATE tasks SET completed = ? WHERE id = ?");
        if ($stmt->execute([$completed, $id])) {
            echo json_encode(['success' => true, 'id' => $id, 'completed' => (bool)$completed]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Update failed']);
        }
    } elseif ($method === 'DELETE') {
        // Delete task
        $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
        if ($stmt->execute([$id])) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Delete failed']);
        }
    }
} else {
    http_response_code(404);
    echo json_encode(['error' => 'API endpoint not found']);
}
?>