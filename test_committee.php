<?php
require_once __DIR__ . '/config/database.php';
header('Content-Type: application/json');
try {
    $rows = $pdo->query('SELECT * FROM committees')->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(["status" => "ok", "data" => $rows]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
