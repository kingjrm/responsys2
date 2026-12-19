<?php
header("Access-Control-Allow-Origin: *");
require_once '../db_config.php'; // Ensure this sets up $conn as a MySQLi connection

header('Content-Type: application/json');

try {
    // Query to fetch only active hazards
    $sql = "SELECT hazard_id, hazard_type, status, description, location, date_created FROM hazards WHERE status = ?";
    $stmt = $conn->prepare($sql);
    $status = 'Active';
    $stmt->bind_param("s", $status);
    $stmt->execute();
    $result = $stmt->get_result();

    if (!$result) {
        // Handle query error
        throw new Exception("Query failed: " . $conn->error);
    }

    $hazards = [];
    while ($row = $result->fetch_assoc()) {
        $hazards[] = $row;
    }

    echo json_encode([
        'status' => 'success',
        'hazards' => $hazards
    ]);
    $stmt->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
    if (isset($stmt) && $stmt instanceof PostgresStatement) {
        $stmt->close();
    }
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>