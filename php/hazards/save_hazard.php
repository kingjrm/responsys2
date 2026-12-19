<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user']) || $_SESSION['user'] !== true) {
    if (php_sapi_name() !== 'cli' && (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest')) {
        header('Location: ../../components/not_authorized.php');
        exit;
    }
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    exit;
}

include('../db_config.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $hazard_type = $_POST['hazard_type'];
    $status = "Active";
    $description = $_POST['description'];
    $location = $_POST['location']; // JSON data
    // $affected_barangays = isset($_POST['affected_barangays']) ? $_POST['affected_barangays'] : "Unknown";
    $user_id = $_SESSION['user_id'];

    try {
        $conn->begin_transaction();

        // First insert the hazard
        $stmt = $conn->prepare("INSERT INTO hazards (hazard_type, description, status, location, user_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $hazard_type, $description, $status, $location, $user_id);
        $stmt->execute();
        
        $hazard_id = $conn->insert_id;

        // Insert into junction table for each affected barangay
        $affected = explode(',', $_POST['affected_barangays']);
        foreach($affected as $barangay_name) {
            $barangay_name = trim($barangay_name);
            
            // Get barangay_id
            $stmt2 = $conn->prepare("SELECT barangay_id FROM barangays WHERE barangay_name = ?");
            $stmt2->bind_param("s", $barangay_name);
            $stmt2->execute();
            $result = $stmt2->get_result();
            
            if($row = $result->fetch_assoc()) {
                // Insert into junction table
                $stmt3 = $conn->prepare("INSERT INTO hazard_barangay (hazard_id, barangay_id) VALUES (?, ?)");
                $stmt3->bind_param("ii", $hazard_id, $row['barangay_id']);
                $stmt3->execute();
                $stmt3->close();
            }
            $stmt2->close();
        }

        $conn->commit();
        echo json_encode(['success' => true]);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        if (isset($conn)) $conn->close();
        exit;
    }
    if (isset($conn)) $conn->close();
}
?>