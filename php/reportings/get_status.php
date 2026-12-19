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
$previousToken = isset($_GET['token']) ? $_GET['token'] : '';

// Function to get current status token
function getStatusToken($conn) {
    $query = "SELECT COUNT(*) as total, MAX(updated_at) as last_update FROM reports";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}

// Function to get all report statuses
function getStatuses($conn) {
    $sql = "SELECT report_id, status FROM reports";
    $result = $conn->query($sql);
    
    $statuses = [];
    while ($row = $result->fetch_assoc()) {
        $statuses[] = [
            'report_id' => (int)$row['report_id'],
            'status' => $row['status']
        ];
    }
    return $statuses;
}

// Long polling loop
$timeout = 30;
$start = time();

try {
    while (time() - $start < $timeout) {
        $currentToken = getStatusToken($conn);
        
        if ($currentToken !== $previousToken) {
            $statuses = getStatuses($conn);
            echo json_encode([
                'token' => $currentToken,
                'statuses' => $statuses,
                'timestamp' => time()
            ]);
            if (isset($conn)) $conn->close();
            exit;
        }

        sleep(5); // Check every 5 seconds
    }

    // If timeout reached with no changes, return current state (not just empty)
    echo json_encode([
        'token' => $previousToken,
        'statuses' => getStatuses($conn),
        'timestamp' => time()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'error' => $e->getMessage()
    ]);
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>