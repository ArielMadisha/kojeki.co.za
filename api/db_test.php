<?php
// Simple DB connection tester using api/config.php values
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $mysqli = db_connect();
    $res = $mysqli->query('SELECT NOW() as now');
    if ($res) {
        $row = $res->fetch_assoc();
        echo json_encode(['success' => true, 'time' => $row['now']]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Query failed']);
    }
    $mysqli->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
