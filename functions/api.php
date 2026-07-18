<?php
session_start();
require 'db_config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Publicly accessible so players can easily read the active channel lists
    $result = $conn->query("SELECT id, name, url, category as `group`, logo, is_favorite as favorite FROM channels ORDER BY id DESC");
    $channels = [];
    while ($row = $result->fetch_assoc()) {
        $row['favorite'] = (bool)$row['favorite'];
        $channels[] = $row;
    }
    echo json_encode($channels);
    exit;
}

// Stop access if the user is not logged in as Admin for POST/PUT/DELETE
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access. Log-in required.']);
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid data payload.']);
        exit;
    }

    // Begin database transaction for performance and data safety
    $conn->begin_transaction();
    try {
        $conn->query("TRUNCATE TABLE channels");

        $stmt = $conn->prepare("INSERT INTO channels (name, url, category, logo, is_favorite) VALUES (?, ?, ?, ?, ?)");
        
        foreach ($data as $ch) {
            $name = trim($ch['name'] ?? 'Imported Channel');
            $url = trim($ch['url'] ?? '');
            $category = trim($ch['group'] ?? 'Custom Channel');
            $logo = trim($ch['logo'] ?? '');
            $favorite = !empty($ch['favorite']) ? 1 : 0;

            if (!empty($url)) {
                $stmt->bind_param("ssssi", $name, $url, $category, $logo, $favorite);
                $stmt->execute();
            }
        }
        
        $stmt->close();
        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'Database synchronized successfully!']);
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}
?>