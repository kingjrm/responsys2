<?php
session_start();
include '../db_config.php';

header('Content-Type: application/json');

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

$userID = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $conn->begin_transaction();

        $hazard_id = $_POST["hazard_id"];
        $location = $_POST["location"];
        $affected_barangays = isset($_POST['affected_barangays']) ? explode(',', $_POST['affected_barangays']) : [];

        // Update hazard location
        $query = "UPDATE hazards SET location = ? WHERE hazard_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $location, $hazard_id);
        $stmt->execute();

        // First, delete existing barangay associations
        $delete_query = "DELETE FROM hazard_barangay WHERE hazard_id = ?";
        $delete_stmt = $conn->prepare($delete_query);
        $delete_stmt->bind_param("i", $hazard_id);
        $delete_stmt->execute();

        // Then insert new barangay associations
        foreach ($affected_barangays as $barangay_name) {
            $barangay_name = trim($barangay_name);
            
            // Get barangay_id
            $stmt = $conn->prepare("SELECT barangay_id FROM barangays WHERE barangay_name = ?");
            $stmt->bind_param("s", $barangay_name);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                // Insert into junction table
                $stmt = $conn->prepare("INSERT INTO hazard_barangay (hazard_id, barangay_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $hazard_id, $row['barangay_id']);
                $stmt->execute();
            }
        }

        // Fetch updated hazard data
        $fetch_query = "SELECT h.hazard_id, h.hazard_type, h.status, h.description, h.location,
                       GROUP_CONCAT(b.barangay_name ORDER BY b.barangay_name ASC SEPARATOR ', ') as affected_barangays 
                       FROM hazards h
                       LEFT JOIN hazard_barangay hb ON h.hazard_id = hb.hazard_id
                       LEFT JOIN barangays b ON hb.barangay_id = b.barangay_id
                       WHERE h.hazard_id = ?
                       GROUP BY h.hazard_id";
        $fetch_stmt = $conn->prepare($fetch_query);
        $fetch_stmt->bind_param("i", $hazard_id);
        $fetch_stmt->execute();
        $result = $fetch_stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $conn->commit();
            echo json_encode($row);
        } else {
            throw new Exception("Hazard not found after update.");
        }

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(["error" => "Error updating hazard: " . $e->getMessage()]);
        if (isset($conn)) $conn->close();
        exit;
    }

    if (isset($conn)) $conn->close();
}
?>