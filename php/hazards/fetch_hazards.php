<?php
session_start();
header('Content-Type: application/json');
include('../db_config.php');

// Check if user is logged in
if (!isset($_SESSION['user']) || $_SESSION['user'] !== true) {
    if (php_sapi_name() !== 'cli' && (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest')) {
        header('Location: ../../components/not_authorized.php');
        if (isset($conn)) $conn->close();
        exit;
    }
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    if (isset($conn)) $conn->close();
    exit;
}

session_write_close();

// Get previous token from frontend
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $previousToken = isset($input['token']) ? $input['token'] : '';
} else {
    $previousToken = '';
}

// Function to get current hazards token
function getHazardsToken($conn) {
    $query = "SELECT COUNT(*) as total, MAX(updated_at) as last_update FROM hazards WHERE status = 'active'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}

// Function to get active hazards
function getHazards($conn) {
    $query = "SELECT hazard_id, hazard_type, description, status, location FROM hazards WHERE status = 'active'";
    $result = $conn->query($query);
    
    $hazards = [];
    while ($row = $result->fetch_assoc()) {
        $hazards[] = [
            "hazard_id" => (int)$row["hazard_id"],
            "hazard_type" => $row["hazard_type"],
            "description" => $row["description"],
            "status" => $row["status"],
            "location" => $row["location"]
        ];
    }
    return $hazards;
}

// Long polling loop
$timeout = 30;
$start = time();

try {
    while (time() - $start < $timeout) {
        $currentToken = getHazardsToken($conn);
        
        if ($currentToken !== $previousToken) {
            $hazards = getHazards($conn);
            echo json_encode([
                "token" => $currentToken,
                "hazards" => $hazards,
                "timestamp" => time()
            ]);
            if (isset($conn)) $conn->close();
            exit;
        }
        
        sleep(5); // Check every 5 seconds
    }

    // If timeout reached with no changes
    echo json_encode([
        "token" => $previousToken,
        "hazards" => [],
        "timestamp" => time()
    ]);
} catch (Exception $e) {
    echo json_encode([
        "error" => $e->getMessage()
    ]);
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>