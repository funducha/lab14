<?php
session_start();
header("Content-Type: application/json");

// Проверка авторизации (из лаб12)
if (!isset($_SESSION['user'])) {
    echo json_encode(["status" => "error", "message" => "Не авторизован"]);
    exit;
}

$currentUser = $_SESSION['user'];
$data = json_decode(file_get_contents("php://input"), true);
$action = $data['action'] ?? '';

// Загрузка задач из файла
$tasks = [];
if (file_exists('tasks.json')) {
    $tasks = json_decode(file_get_contents('tasks.json'), true) ?? [];
}

switch ($action) {
    case 'read':
        // Фильтруем задачи только для текущего пользователя
        $userTasks = array_filter($tasks, function($task) use ($currentUser) {
            return $task['user'] === $currentUser;
        });
        echo json_encode([
            "status" => "success",
            "tasks" => array_values($userTasks)
        ]);
        break;
        
    case 'add':
        // Добавление новой задачи
        $newTask = [
            "id" => time(),
            "user" => $currentUser,
            "text" => $data['text']
        ];
        $tasks[] = $newTask;
        file_put_contents('tasks.json', json_encode($tasks, JSON_PRETTY_PRINT));
        echo json_encode(["status" => "success"]);
        break;
        
    case 'delete':
        // Удаление задачи с проверкой принадлежности пользователю
        $idToDelete = $data['id'];
        foreach ($tasks as $key => $task) {
            if ($task['id'] == $idToDelete && $task['user'] === $currentUser) {
                unset($tasks[$key]);
                break;
            }
        }
        file_put_contents('tasks.json', json_encode(array_values($tasks), JSON_PRETTY_PRINT));
        echo json_encode(["status" => "success"]);
        break;
        
    default:
        echo json_encode(["status" => "error", "message" => "Неизвестное действие"]);
}
?>